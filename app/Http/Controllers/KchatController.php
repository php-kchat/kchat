<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Carbon\Carbon;

class KchatController extends Controller
{
    function kchat(Request $request){
        $input = $request->validate([
            'chat' => 'sometimes|nullable|integer|min:1',
            'message' => 'sometimes|nullable|string',
            'whiteboard' => 'sometimes|boolean',
            'previous' => 'sometimes|boolean',
        ]);

		$data = [];
		
		// If user has opened chat
		if(!empty($input['chat'])){
			
			// Insert Message and Update id in conversations
			if(!empty($input['message'])){
				
                $type = 0;
                
                if(!empty($input['whiteboard'])){
                    $type = 1;
                }
                
				DB::transaction(function() use ($input, $type) {
					$id = DB::table('messages')->insertGetId([
						'user_id' => Auth()->user()->id,
						'message' => $input['message'],
						'conversation_id' => $input['chat'],
						'created_at' => now(),
						'type' => $type,
					]);
					DB::table('conversations')->where('id', $input['chat'])->update(['message_id' => $id]);
				});
				
			}
			
			// checking if user is participant of conversation
			$isParticipant = DB::table('participants')
				->where(['conversation_id' => $input['chat'], 'user_id' => Auth()->user()->id])
				->exists();
			
			if($isParticipant){
							
                $_tmp = DB::table('messages')
                    ->join('users', 'messages.user_id', '=', 'users.id')
                    ->where('messages.conversation_id', $input['chat'])
                    ->select('messages.message', 'messages.type', 'messages.created_at', 'users.first_name', 'users.last_name', 'users.photo', 'messages.id', 'users.id as user_id')
                    ->orderBy('messages.id', 'DESC');
				
				if (session()->has('message_id')){
                    
                    // This is to load Old Messages
                    if(array_key_exists('previous', $input)){

                        $data['previous'] = true;
                        
                        $_tmp->limit(25);
                        
                        if(session()->has('previous')){
                            session()->put('previous',(session()->get('previous') + 1));
                        }else{
                            session()->put('previous',1);
                        }
                        
                        $_tmp->offset(25*session()->get('previous'));
                        
                    }else{
                        // This is to load New Messages
                        $_tmp->where('messages.id', '>', session()->get('message_id'));
                    }
                    
				}else{
                    // limit message on first access
					$_tmp->limit(25);
				}
				
				$data['messages'] = $_tmp->get()->toArray();
				
                // Reverse when its new message only
                if(!array_key_exists('previous', $input)){
                    $data['messages'] = array_reverse($data['messages']);
                }
			
                foreach($data['messages'] as $i => $v){
                    $data['messages'][$i]->first_name = htmlentities($data['messages'][$i]->first_name);
                    $data['messages'][$i]->last_name = htmlentities($data['messages'][$i]->last_name);
                    $data['messages'][$i]->message = htmlentities($data['messages'][$i]->message);
                }
            
				if(count($data['messages'])){
                    
					if(end($data['messages'])->id > session()->get('message_id')){
                        
                        session()->put('message_id', end($data['messages'])->id);
                        
                        DB::table('participants')
							->where(['conversation_id' => $input['chat'], 'user_id' => Auth()->user()->id])
							->update(['seen' => end($data['messages'])->id]);
                        
                    }
					
				}
				
			}
		}
		
		/*
			This is to show latest messages of all conversations
		*/ 
		
		$tmp = DB::table('participants')
			->select('messages.id as mid', 'messages.created_at as date', 'messages.message', 'messages.type', 'messages.user_id', 'users.first_name', 'users.last_name', 'users.photo', 'participants.conversation_id', 'conversations.id', 'conversations.message_id', 'conversations.conversation_name', 'conversations.photo', 'conversations.created_at', 'conversations.updated_at')
			->join('conversations', 'participants.conversation_id', '=', 'conversations.id')
			->leftJoin('messages', 'messages.id', '=', 'conversations.message_id')
			->leftJoin('users', 'messages.user_id', '=', 'users.id')
			->where('participants.user_id', Auth()->user()->id)
			->orderBy('messages.id', 'DESC')
			->orderBy('conversations.id')
			->limit(50);
        
        $tmp1 = DB::table('messages')
            ->selectRaw('COUNT(messages.id) as unread, messages.conversation_id')
			->join('participants', 'messages.conversation_id', '=', 'participants.conversation_id')
            ->where('participants.user_id', Auth()->user()->id)
            ->whereColumn('messages.id', '>', 'participants.seen')
            ->groupBy('messages.conversation_id')
            ->limit(50);
        
		if (session()->has('chat_id')){
			$tmp->where('messages.id', '>', session()->get('chat_id'));
		}
		
		$data['chats'] = $tmp->get()->toArray();
        
        $unread = [];
        
        foreach($tmp1->get()->toArray() as $v){
            $unread[$v->conversation_id] = $v;
        }
        
        foreach($data['chats'] as $i => $v){
            
            if(isset($unread[$v->conversation_id])){
                $data['chats'][$i]->unread = $unread[$v->conversation_id]->unread;
            }
            $data['chats'][$i]->conversation_name = htmlentities($data['chats'][$i]->conversation_name);
            $data['chats'][$i]->first_name = htmlentities($data['chats'][$i]->first_name);
            $data['chats'][$i]->last_name = htmlentities($data['chats'][$i]->last_name);
            $data['chats'][$i]->message = htmlentities($data['chats'][$i]->message);
        }
		
        $data['chats'] = array_reverse($data['chats']);
        
		if(count($data['chats'])){
            if(end($data['chats'])->mid > session()->get('chat_id')){
                session()->put('chat_id', end($data['chats'])->mid);
            }
		}
        
		return json_encode($data);
	}
    
    function getConvo(Request $request){
        $input = $request->validate([
            'convo_like' => 'sometimes|nullable|string|max:255',
        ]);

        $tmp = DB::table('participants')
			->select('conversations.id', 'conversations.conversation_name', 'conversations.photo', 'conversations.created_at')
			->join('conversations', 'participants.conversation_id', '=', 'conversations.id')
			->where('participants.user_id', Auth()->user()->id)
			->where('conversations.conversation_name', 'like', '%'.($input['convo_like'] ?? '').'%')
			->limit(25)
			->get()
			->toArray();
        
        foreach($tmp as $i => $v){
            $tmp[$i]->conversation_name = htmlentities($tmp[$i]->conversation_name);
        }
        
        return json_encode($tmp);
        
    }
    
    function attachments(Request $request){
        $input = $request->validate([
            'chat' => 'required|integer|min:1',
            'files' => 'required|array|min:1',
            'files.*' => 'required|file',
        ]);

        // Checking if user is part of conversation
        $isParticipant = DB::table('participants')
			->where(['conversation_id' => $input['chat'], 'user_id' => Auth()->user()->id])
			->exists();

        if(!$isParticipant){
            return false;
        }
        
        $uploadpath = Cache::remember('settings.uploadpath', 3600, function() {
            return DB::table('settings')->where('key', 'uploadpath')->value('value');
        });
        
        if(!$uploadpath){
            if($request->role == 'admin'){
                return json_encode(['error' => 'File upload path is not set']);
            }
            return json_encode(['error' => 'File upload Failed']);
        }
        
        $files = $input['files'];
        
        $json = [];
        
        DB::transaction(function() use ($files, &$json, $input, $uploadpath) {
            foreach($files as $file){
                $item = [];
                
                $item['Name'] = $file->getClientOriginalName();
                $item['uuid'] = Str::uuid()->toString();
                $file->move($uploadpath, $item['uuid']);
                $item['MimeType'] = explode('/', $file->getClientMimeType());
                $json[] = $item;
                
                $item['MimeType'] = $file->getClientMimeType();
                $item['conversation_id'] = $input['chat'];
                
                DB::table('files')->insert($item);
            }

            $id = DB::table('messages')->insertGetId([
                'user_id' => Auth()->user()->id,
                'message' => json_encode($json),
                'conversation_id' => $input['chat'],
                'created_at' => now(),
                'type' => 2,
            ]);
            
            DB::table('conversations')->where('id', $input['chat'])->update(['message_id' => $id]);
        });
        
        return json_encode([]);
    }
    
    function downattch(Request $request){
        
        $file = DB::table('files')->where('uuid', $request->uuid)->first();
        
        if(!$file){
            abort(404);
        }
        
        // Checking if user is part of conversation
        $isParticipant = DB::table('participants')
			->where(['conversation_id' => $file->conversation_id, 'user_id' => Auth()->user()->id])
			->exists();

        if(!$isParticipant){
            return false;
        }
        
        $uploadpath = Cache::remember('settings.uploadpath', 3600, function() {
            return DB::table('settings')->where('key', 'uploadpath')->value('value');
        });
        
        if(!$uploadpath){
            return false;
        }
        
        $pathToFile = $uploadpath.'/'.$file->uuid;
        
        if(!file_exists($pathToFile)){
            abort(404);
        }
        
        $headers = [
            'Content-Type' => $file->MimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $file->Name) . '"',
        ];

        return response()->file($pathToFile, $headers);
    }
}
