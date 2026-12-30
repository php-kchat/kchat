<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Session;
use Hash;
use Illuminate\Support\Facades\Auth;
use KChat\ActivityLog;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
	
    function signon(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'sometimes|nullable|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        $id = DB::table('users')->insertGetId([
            'first_name'  =>  $data['first_name'],
            'last_name'  =>  $data['last_name'],
            'email' =>  $data['email'],
            'phone' =>  $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
		
        if($id == 1){
            DB::table('users')
            ->where('id',$id)
            ->limit(1)
            ->update(['role' => '0']);
        }
        
        return redirect('login');
    }
	
    function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        
        if(Auth::attempt($credentials)){
			ActivityLog::log()->save('Login','You have successfully logged in.');
		}
        
        return json_encode([]);
    }

    function logout(Request $request)
    {
		ActivityLog::log()->save('Logout','You have successfully logged out.');
		
        Session::flush();

        Auth::logout();
        
        return json_encode([]);
    }
}
