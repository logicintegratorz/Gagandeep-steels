<?php
namespace App\Http\Controllers;

use App\Models\{CrmNotification, NotificationBroadcast, Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

final class NotificationBroadcastController
{
    private function requireAdministrator(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }

    public function compose(Request $request)
    {
        $this->requireAdministrator($request);
        return view('notifications.compose', [
            'roles'=>Role::withCount(['users'=>fn($q)=>$q->where('active',true)])->orderBy('name')->get(),
            'recipients'=>User::with('role')->where('active',true)->orderBy('name')->get(),
        ]);
    }
    public function store(Request $request)
    {
        $this->requireAdministrator($request);
        foreach (['title','message'] as $field) if (is_string($request->input($field))) $request->merge([$field=>trim($request->input($field))]);
        $data = $request->validate([
            'submission_key'=>['required','uuid'],
            'title'=>['nullable','string','max:120','required_without:message'],
            'message'=>['nullable','string','max:2000','required_without:title'],
            'audience'=>['required',Rule::in(['all','roles','users'])],
            'recipient_id'=>['nullable','integer','exists:users,id'],
            'role_ids'=>['exclude_unless:audience,roles','required','array','min:1','max:500'],
            'role_ids.*'=>['integer','distinct','exists:roles,id'],
            // Keep selected users even if an older browser has left the hidden
            // audience field at "all". The explicit checked users are the
            // user's intended recipients and must win over that stale value.
            'user_ids'=>['nullable','array','min:1','max:500'],
            'user_ids.*'=>['integer','distinct','exists:users,id'],
        ]);
        if (!empty($data['recipient_id'])) {
            $data['audience'] = 'users';
            $data['user_ids'] = [(int) $data['recipient_id']];
        }
        if (!empty($data['user_ids'])) {
            $data['audience'] = 'users';
        }
        if ($data['audience'] === 'users' && empty($data['user_ids'])) {
            throw ValidationException::withMessages(['user_ids'=>'Select at least one active user.']);
        }
        $data['title'] = $data['title'] ?? '';
        $data['message'] = $data['message'] ?? '';
        if ($existing = NotificationBroadcast::where('submission_key',$data['submission_key'])->first()) return $this->alreadySent($request,$existing);
        try {
            $count = DB::transaction(function () use ($request,$data) {
                $query = User::where('active',true)->orderBy('id');
                if ($data['audience']==='roles') $query->whereIn('role_id',$data['role_ids']);
                if ($data['audience']==='users') $query->whereIn('id',$data['user_ids']);
                $ids = $query->sharedLock()->pluck('id');
                if ($ids->isEmpty()) throw ValidationException::withMessages(['audience'=>'No active users match the selected recipients.']);
                $broadcast = NotificationBroadcast::create([
                    'sender_id'=>$request->user()->id,'submission_key'=>$data['submission_key'],'title'=>$data['title'],
                    'message'=>$data['message'],'audience'=>$data['audience'],'recipient_count'=>$ids->count(),
                ]);
                foreach ($ids->chunk(300) as $chunk) {
                    CrmNotification::insert($chunk->map(fn($id)=>[
                        'user_id'=>$id,'broadcast_id'=>$broadcast->id,'title'=>$data['title'],
                        'message'=>'From '.$request->user()->name.': '.$data['message'],'permission'=>null,
                        'read_at'=>null,'created_at'=>now(),'updated_at'=>now(),
                    ])->all());
                }
                return $ids->count();
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = NotificationBroadcast::where('submission_key',$data['submission_key'])->first();
            if (!$existing) throw $exception;
            return $this->alreadySent($request,$existing);
        }
        return back()->with('success','Message sent to '.$count.' active '.($count===1?'user.':'users.'))->with('message_popup', true);
    }
    private function alreadySent(Request $request, NotificationBroadcast $broadcast)
    {
        abort_unless($broadcast->sender_id===$request->user()->id,403);
        return back()->with('status','This notification was already sent. No duplicate was created.')->with('message_popup', true);
    }
    public function index(Request $request)
    {
        $this->requireAdministrator($request);
        $query=NotificationBroadcast::with('sender')->withCount(['deliveries as read_count'=>fn($q)=>$q->whereNotNull('read_at')]);
        return view('notifications.sent',['broadcasts'=>$query->orderByDesc('id')->paginate(15)]);
    }
    public function recall(Request $request, NotificationBroadcast $broadcast)
    {
        $this->requireAdministrator($request);
        NotificationBroadcast::whereKey($broadcast->id)->whereNull('recalled_at')->update(['recalled_at'=>now()]);
        return back()->with('success','Notification recalled. It is no longer visible in recipients’ inboxes.')->with('message_popup', true);
    }
    public function update(Request $request, NotificationBroadcast $broadcast)
    {
        $this->requireAdministrator($request);
        foreach (['title','message'] as $field) if (is_string($request->input($field))) $request->merge([$field => trim($request->input($field))]);
        $data = $request->validate([
            'title'=>['nullable','string','max:120','required_without:message'],
            'message'=>['nullable','string','max:2000','required_without:title'],
            'audience'=>['nullable',Rule::in(['all','users'])],
            'user_ids'=>['nullable','array','min:1','max:500'],
            'user_ids.*'=>['integer','distinct','exists:users,id'],
        ]);
        $data['title'] = $data['title'] ?? '';
        $data['message'] = $data['message'] ?? '';
        $replaceRecipients = $request->has('audience') || $request->has('user_ids');
        if ($replaceRecipients && ($data['audience'] ?? null) === 'users' && empty($data['user_ids'])) {
            throw ValidationException::withMessages(['user_ids'=>'Select at least one active user.']);
        }
        DB::transaction(function () use ($broadcast, $data, $replaceRecipients) {
            $update = ['title'=>$data['title'], 'message'=>$data['message']];
            if ($replaceRecipients) {
                // Explicit user ticks always take priority over a stale hidden
                // audience field left by the popup while editing.
                $audience = !empty($data['user_ids']) ? 'users' : ($data['audience'] ?? 'all');
                $ids = User::where('active', true)->orderBy('id')
                    ->when($audience === 'users', fn ($users) => $users->whereIn('id', $data['user_ids']))
                    ->pluck('id');
                if ($ids->isEmpty()) throw ValidationException::withMessages(['user_ids'=>'No active users match the selected recipients.']);
                $update += ['audience'=>$audience, 'recipient_count'=>$ids->count()];
                CrmNotification::where('broadcast_id', $broadcast->id)->delete();
                $now = now();
                foreach ($ids->chunk(300) as $chunk) {
                    CrmNotification::insert($chunk->map(fn($id)=>[
                        'user_id'=>$id,'broadcast_id'=>$broadcast->id,'title'=>$data['title'],
                        'message'=>'From '.($broadcast->sender?->name ?: 'Administrator').': '.$data['message'],
                        'permission'=>null,'read_at'=>null,'created_at'=>$now,'updated_at'=>$now,
                    ])->all());
                }
            } else {
                CrmNotification::where('broadcast_id', $broadcast->id)->update([
                    'title'=>$data['title'], 'message'=>'From '.($broadcast->sender?->name ?: 'Administrator').': '.$data['message'], 'updated_at'=>now(),
                ]);
            }
            $broadcast->update($update);
        });
        return back()->with('success', $replaceRecipients ? 'Message and selected recipients updated.' : 'Sent message updated for all recipients.')->with('message_popup', true);
    }
    public function destroy(Request $request, NotificationBroadcast $broadcast)
    {
        $this->requireAdministrator($request);
        DB::transaction(function () use ($broadcast) {
            CrmNotification::where('broadcast_id', $broadcast->id)->delete();
            $broadcast->delete();
        });
        return back()->with('success', 'Sent message and its delivery records were deleted.')->with('message_popup', true);
    }
    public function resend(Request $request, NotificationBroadcast $broadcast)
    {
        $this->requireAdministrator($request);
        $ids = User::where('active', true)->whereIn('id', $broadcast->deliveries()->pluck('user_id'))->orderBy('id')->pluck('id');
        if ($ids->isEmpty()) return back()->withErrors(['message'=>'This message has no active original recipients to resend to.'])->with('message_popup', true);

        DB::transaction(function () use ($request, $broadcast, $ids) {
            // A resend reactivates the same broadcast. Keeping one record makes
            // Message History accurate and avoids creating duplicate entries.
            // Previous deliveries are hidden and one fresh delivery is created
            // per original recipient so the resend appears as a new message.
            $sentAt = now();
            $broadcast->update(['recalled_at'=>null, 'recipient_count'=>$ids->count()]);
            CrmNotification::where('broadcast_id', $broadcast->id)->whereIn('user_id', $ids)->update([
                'dismissed_at'=>$sentAt,
                'updated_at'=>$sentAt,
            ]);
            foreach ($ids->chunk(300) as $chunk) {
                CrmNotification::insert($chunk->map(fn($id)=>[
                    'user_id'=>$id,
                    'broadcast_id'=>$broadcast->id,
                    'title'=>$broadcast->title,
                    'message'=>'From '.$request->user()->name.': '.$broadcast->message,
                    'permission'=>null,
                    'read_at'=>null,
                    'dismissed_at'=>null,
                    'created_at'=>$sentAt,
                    'updated_at'=>$sentAt,
                ])->all());
            }
        });
        return back()->with('success', 'Message resent to '.$ids->count().' active '.($ids->count() === 1 ? 'user.' : 'users.').' The existing history entry was updated.')->with('message_popup', true);
    }
}
