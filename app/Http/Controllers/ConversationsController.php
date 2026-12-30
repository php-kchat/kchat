<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use KChat\ActivityLog;
use KChat\NotificationsLog;

class ConversationsController extends Controller
{
    function Conversations(Request $request){
        
        $conversations = DB::table('participants')
            ->select('conversations.id as id', 'conversations.conversation_name as name', 'conversations.photo as photo', 'conversations.created_at as created_at')
            ->selectRaw('COUNT(p.user_id) as members')
            ->join('conversations', 'participants.conversation_id', '=', 'conversations.id')
            ->join('participants as p', 'p.conversation_id', '=', 'conversations.id')
            ->where('participants.user_id', Auth()->user()->id)
            ->orderBy('conversations.created_at', 'DESC')
            ->groupBy('conversations.id', 'conversations.conversation_name', 'conversations.photo', 'conversations.created_at')
            ->paginate(10);

		$pages = range(1, $conversations->lastPage());
        
        if($request->role == 'admin'){
            return view('admin.conversations',compact('conversations','pages'));
        }
        
        return view('user.conversations',compact('conversations','pages'));
    }
    
    function delete(Request $request){
        $data = $request->validate([
            'id' => 'sometimes|integer|min:1',
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);

        $ids = isset($data['id']) ? [$data['id']] : array_filter($data['ids'] ?? []);

		if(count($ids) == 0){
            return json_encode(['error' => 'No conversation is selected']);
        }
        
        //This is to ensure that a user can only delete conversations in which he/she is a participant.
        $conversations = DB::table('participants')
        ->select('conversation_id')
        ->where('user_id',Auth()->user()->id)
        ->whereIn('conversation_id',$ids)
        ->get()
        ->toArray();
        
        $ids = [];
        
        foreach($conversations as $k => $conversation){
            $ids[] = $conversation->conversation_id;
        }
        
        $conversations = DB::table('conversations')
        ->select('id','conversation_name')
        ->whereIn('id',$ids)
        ->get()
        ->toArray();
        
        $conversation_name = [];
        
        foreach($conversations as $conversation){
            $conversation_name[$conversation->id] = $conversation->conversation_name;
        }
        
        $participants = DB::table('participants')
        ->select('conversation_id','user_id')
        ->whereIn('conversation_id',$ids)
        ->get()
        ->toArray();
        
        DB::transaction(function() use ($ids, $conversation_name) {
            ActivityLog::log()->save('Conversation','You have deleted conversation '.implode(',',$conversation_name).'.');
            DB::table('conversations')->whereIn('id',$ids)->delete();
        });
        
        $tmp = [];
        
        foreach($participants as $participant){
            $tmp[$conversation_name[$participant->conversation_id]][] = $participant->user_id;
        }
        
        foreach($tmp as $group => $ids){
            NotificationsLog::log()->save($ids,'Conversation',Auth()->user()->email.' have deleted conversation '.$group.'.');
        }
        
        return json_encode($participants);
	}
}
