<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use Illuminate\Http\Request;

class MemberPortalController extends Controller
{
    protected function member(Request $request)
    {
        $member = $request->user()->member;

        abort_if(!$member, 404, 'No member profile linked to this account.');

        return $member;
    }

    public function dashboard(Request $request)
    {
        $member = $this->member($request);
        $member->loadCount('birds');

        $stats = [
            'birds' => $member->birds()->count(),
            'active_birds' => $member->birds()->where('status', 'active')->count(),
            'membership_fees_paid' => $member->membershipFees()->sum('amount'),
            'grazing_fees_paid' => $member->grazingFees()->sum('amount'),
            'sales_total' => $member->sales()->sum('total_amount'),
        ];

        return view('member.dashboard', compact('member', 'stats'));
    }

    public function birds(Request $request)
    {
        $member = $this->member($request);
        $birds = $member->birds()->with('monthlyImages')->paginate(12);

        return view('member.birds', compact('member', 'birds'));
    }

    public function payments(Request $request)
    {
        $member = $this->member($request);
        $membershipFees = $member->membershipFees()->latest('payment_date')->get();
        $grazingFees = $member->grazingFees()->latest('payment_date')->get();
        $sales = $member->sales()->with('payments')->latest('sale_date')->get();

        return view('member.payments', compact('member', 'membershipFees', 'grazingFees', 'sales'));
    }

    public function chat(Request $request)
    {
        $member = $this->member($request);
        $messages = $member->chatMessages()->with('sender')->orderBy('id')->get();
        ChatMessage::unreadByMember($member)->update(['is_read' => true]);

        return view('member.chat', compact('member', 'messages'));
    }

    public function sendChat(Request $request)
    {
        $member = $this->member($request);

        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);

        ChatMessage::create([
            'member_id' => $member->id,
            'sender_user_id' => $request->user()->id,
            'receiver_user_id' => null,
            'message' => $data['message'],
        ]);

        return redirect()->route('member.chat')->with('success', 'Message sent.');
    }
}
