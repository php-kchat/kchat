<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    function messages(Request $request){
		
		$chat = $request->chat;
		
		$conversation[0] = false;
		
		if(empty($chat)){
			
			$chat = '';
			
		}else{
			
			// Checking if user is part of conversation
			$tmp = DB::table('participants')->where(['conversation_id' => $chat,'user_id' => Auth()->user()->id])->get()->toArray();

			if(count($tmp)){

				$conversation = DB::table('conversations')
				->where('id',$chat)
				->get();
				
			}
		}
		
		$conversation = $conversation[0];
        
		return view('common.msg',compact('chat','conversation'));
	}
    
    function UpdateConversation(Request $request){

        $input = $request->validate([
            'group_id' => 'required|integer|min:1',
            'grpname' => 'required|string|max:255',
            'photo' => $request->hasFile('photo') ? 'file' : 'nullable|string',
        ]);

        if($input['grpname'] == null){
            return json_encode(['error' => 'Group name is empty']);
        }
        
        // checking if user is participant of conversation also fetching conversation_id
        $tmp = DB::table('participants')->where(['conversation_id' => $input['group_id'],'user_id' => Auth()->user()->id])->get()->toArray();
        
        if(count($tmp)){
                
            $data = [];
            
            $file = $request->file('photo');
            
            if(!empty($file)){
                $image_path = $file->getClientOriginalName();
                $path = '/images/' . $image_path;
                $file->move(public_path('/images'), $image_path);
                $data['photo'] = $path;
            }
            
            $data['updated_at'] = now();
            
            if(!empty($input['grpname'])){
                $data['conversation_name'] = $input['grpname'];
            }
            
            DB::table('conversations')
            ->where('id',$input['group_id'])
            ->limit(1)
            ->update($data);
            
        }
        
        return json_encode([]);
    }
}
