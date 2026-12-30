<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Hash;
use KChat\ActivityLog;
use KChat\NotificationsLog;

class UserController extends Controller
{
	
    function members_ajax(Request $request){
        $data = $request->validate([
            'ms' => 'sometimes|nullable|string|max:255',
        ]);

		$users = DB::table('users');
		
        if(!empty($data['ms'])){
            $ms = $data['ms'];
            $users->where('email', 'like', '%'.$data['ms'].'%');
        }
        
        $users = $users->paginate(10);
        
		$keys = array_column($users->items(),'id');
		
		$values = array_map([$this,"SecrurePass"],$users->items());
        
		$jsonusers = array_combine($keys, $values);
		
		$pages = range(1, $users->lastPage());
		
        $ms = '';
        
        if(!empty($data['ms'])){
            $ms = $data['ms'];
        }
        
        if($request->role == 'admin'){
            return view('admin.members_ajax',compact('users','pages','jsonusers','ms'));
        }
        
        return view('user.members_ajax',compact('users','pages','jsonusers','ms'));
	}
	
    function members(Request $request){
		
		$users = DB::table('users');
		
        if(!empty($request->ms)){
            $ms = $request->ms;
            $users->where('email', 'like', '%'.$request->ms.'%');
        }
        
        $users = $users->paginate(10);
        
		$keys = array_column($users->items(),'id');
		
		$values = array_map([$this,"SecrurePass"],$users->items());
        
		$jsonusers = array_combine($keys, $values);
		
		$pages = range(1, $users->lastPage());
		
        $ms = '';
        
        if(!empty($request->ms)){
            $ms = $request->ms;
        }
        
		if($request->role == 'admin'){
            return view('admin.members',compact('users','pages','jsonusers','ms'));
		}
        
        return view('user.members',compact('users','pages','jsonusers','ms'));
	}
	
    function delete_users(Request $request){

        if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		$emails = User::whereIn('id', $ids)->whereIn('role', [1,2])->pluck('email');
		
		if(DB::table('users')->whereIn('id', $ids)->whereIn('role', [1,2])->delete()){
			ActivityLog::log()->save('Deleted','You have Deleted '.$emails->implode(', ').'.');
		}
        
        return json_encode([]);
	}
	
    function set_inactive_users(Request $request){

        if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		if(DB::table('users')->whereIn('id', $ids)->update(['status' => 'Inactive'])){
			
			$emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
			
			ActivityLog::log()->save('Set InActive','You have Set InActive '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'Set InActive',Auth()->user()->email.' Changed your status to InActive');
		}
        
        return json_encode([]);
	}
	
    function set_active_users(Request $request){

        if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		if(DB::table('users')->whereIn('id', $ids)->update(['status' => 'Active'])){
			
			$emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
			
			ActivityLog::log()->save('Set Active','You have Set Active '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'Set Active',Auth()->user()->email.' Changed your status to Active');
		}
        
        return json_encode([]);
	}
	
    function block_users(Request $request){

		if($request->role != 'admin'){
			return false;
		}

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
        
		if(DB::table('users')->whereIn('id', $ids)->update(['status' => 'Blocked'])){
			
			$emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
			
			ActivityLog::log()->save('Blocked','You have Blocked '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'Blocked',Auth()->user()->email.' Blocked you');
		}
        
        return json_encode([]);
	}
	
    function unblock_users(Request $request){

		if($request->role != 'admin'){
			return false;
		}

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
		
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		if(DB::table('users')->whereIn('id', $ids)->update(['status' => 'Active'])){
			
			$emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
			
			ActivityLog::log()->save('UnBlocked','You have unblocked '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'UnBlocked',Auth()->user()->email.' UnBlocked you');
		}
        
        return json_encode([]);
	}
	
    function MakeAdmin(Request $request){

		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		if(DB::table('users')->whereIn('id', $ids)->where('role', 1)->update(['role' => 2])){
			
            $emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
            
			ActivityLog::log()->save('Admin access granted','you have granted admin access to '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'Admin access granted',Auth()->user()->email.' granted admin access to you');
		}
        
        return json_encode([]);
	}
	
    function RevokeAdmin(Request $request){

		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1',
        ]);
        $ids = array_filter($data['ids'] ?? []);
        
		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}
		
		if(DB::table('users')->whereIn('id', $ids)->where('role', 2)->update(['role' => 1])){
			
            $emails = User::whereIn('id', $ids)->pluck('email')->implode(', ');
            
			ActivityLog::log()->save('Admin access revoked','you revoked admin access '.$emails.'.');
			
			NotificationsLog::log()->save($ids, 'Admin access revoked',Auth()->user()->email.' revoked admin access to you');
		}
        
        return json_encode([]);
	}
	
    function Profile(Request $request){
		
        $profile = DB::table('users')->where('id', Auth()->user()->id)->first();
		
        $departments = DB::table('departments')->get();
        
        $profile->department = json_decode($profile->department);
        
        if (json_last_error() != 0) {
            $profile->department = [];
        }
        
		if($request->role != 'admin'){
            return view('user.profile',compact('profile','departments'));
        }
        
        return view('admin.profile',compact('profile','departments'));
		
	}
	
    function NewConversation(Request $request){

        $input = $request->validate([
            'ids' => 'sometimes|array',
            'ids.*' => 'integer|min:1|exists:users,id',
            'grpname' => 'sometimes|nullable|string|max:255',
        ]);
        $ids = array_filter($input['ids'] ?? []);

		if(count($ids) == 0){
			return json_encode(['error' => 'Please select user first']);
		}

        $data = [
			'message_id' => '0',
			'created_at' => now(),
			'updated_at' => now(),
		];
        
        if(!empty($input['grpname'])){
            $data['conversation_name'] = $input['grpname'];
        }
        
		$conversation_id  = DB::table('conversations')->insertGetId($data);
		
		$ids[] = Auth()->user()->id;
		
		$ids = array_unique($ids);
		
		if(count($ids) == 1){
			return json_encode(['error' => 'You are only member of conversations, <strong>Please add two or more member</strong>']);
		}
		
		$data = [];
		
		foreach($ids as $id){
			$data[] = [
				'user_id' => $id,
				'conversation_id' => $conversation_id,
				'created_at' => now(),
				'updated_at' => now(),
			];
		}
		
		DB::table('participants')->insert($data);
        
        return json_encode([]);
		
	}
	
    function SaveProfile(Request $request){

        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'sometimes|nullable|string|max:255',
            'department' => 'sometimes|nullable|string|max:2000',
            'about' => 'sometimes|nullable|string|max:255',
            'password' => 'sometimes|nullable|string|min:6',
            'photo' => $request->hasFile('photo') ? 'file' : 'nullable|string',
        ]);

        if(isset($data['department'])){
            $data['department'] = json_encode(explode(',',$data['department']));
        }
		
		$file = $request->file('photo');
		
		if(!empty($file)){
            if(!is_writable(public_path('/images'))){
                return json_encode(["error" => public_path('/images')." don't exist or don't have permission."]);
            }
			$image_path = $file->getClientOriginalName();
			$ext = substr(strrchr($image_path, '.'), 1);
			$allowed_ext = ["jpg","jpeg","png","gif","svg","webp","bmp","ico","avif","apng"];
			if(!in_array($ext,$allowed_ext)){
                return json_encode(["error" => "Only image allowed to upload."]);
			}
			$path = '/images/' . $image_path;
			$file->move(public_path('/images'), $image_path);
			$data['photo'] = $path;
		}else{
			unset($data['photo']);
		}
		
		if(!empty($data['password'])){
			$data['password'] = Hash::make($data['password']);
		}else{
			unset($data['password']);
		}

        unset($data['email']);
		
		$data['updated_at'] = now();

        $userdata = DB::table('users')
        ->where('id',Auth()->user()->id)->first();
		
		if(file_exists(public_path($userdata->photo))){
			@unlink(public_path($userdata->photo));
		}
		
		DB::table('users')
        ->where('id',Auth()->user()->id)
        ->limit(1)
        ->update($data);
		
		ActivityLog::log()->save('Profile','You have successfully updated your profile.');
        
        return json_encode([]);
		
	}
	
	function SecrurePass($UserDetail){
        
        $tmp = json_decode($UserDetail->department);
        
        if (json_last_error() != 0) {
            $tmp = ['NA'];
        }
        
        $UserDetail->department = implode(', ',$tmp);
        
		unset(
			$UserDetail->password, 
			$UserDetail->email_verified_at, 
			$UserDetail->remember_token
		);
		return $UserDetail;
	}
	
}
