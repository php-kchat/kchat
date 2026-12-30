<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use KChat\SetStatus;

class NotificationController extends Controller
{
    function notification(Request $request){
		
		$infos = DB::table('notifications')->orderBy('id', 'desc')->where('uid',Auth()->user()->id)->paginate(10);
		
		$pages = range(1, $infos->lastPage());
		
		$last = $infos->items();
		
		if(isset($last[0])){
			
			$last = $last[0]->id;
			
			$status = $request->attributes->get('status');
			
			if($status['notification']){
				
				SetStatus::save()->last('notification',$last);
				
			}
		}
        
        if($request->role == 'admin'){
            return view('admin.notifications',compact('infos','pages'));
        }
        
        return view('user.notifications',compact('infos','pages'));
	}
	
    function delete(Request $request){
        $data = $request->validate([
            'id' => 'sometimes|integer|min:1',
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);

        $ids = isset($data['id']) ? [$data['id']] : array_filter($data['ids'] ?? []);

		if(count($ids) == 0){
            return json_encode(['error' => 'No notification is selected']);
        }
			
        DB::table('notifications')
        ->whereIn('id',$ids)
        ->where('uid',Auth()->user()->id)
        ->delete();
        
        return json_encode([]);
	}
}
