<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use KChat\ActivityLog;

class SettingController extends Controller
{
	
    function Setting(Request $request){
        
		if($request->role != 'admin'){
			return false;
        }
        
		$TimeZone = \DateTimeZone::listIdentifiers();
        
		$departments = DB::table('departments')->get();
        
        $settings = DB::table('settings')->get()->toArray();
        
        $tmp = [
            'uploadpath' => '',
            'Timezone' => 'Asia/Kolkata',
        ];
        
        foreach($settings as $setting){
            $tmp[$setting->key] = $setting->value;
        }
        
        $settings = $tmp;
        
        return view('admin.settings',compact('departments','TimeZone','settings'));
	}
	
    function TimeZone(Request $request){
        
		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'timezone' => 'required|timezone',
        ]);
        
		\Settings::set('Timezone',$data['timezone']);
		ActivityLog::log()->save('Timezone','You have successfully updated Timezone to  '.$data['timezone']);
	}
	
    function AddDepartment(Request $request){
        
		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'adddepartment' => 'required|string|max:255',
        ]);

        if($data['adddepartment'] == null){
            return json_encode(array('error' => 'Department field is empty'));
        }
        
		DB::table('departments')->insert(
			['department' => $data['adddepartment']]
		);
		
		ActivityLog::log()->save('Setting','You have successfully Added '.$data['adddepartment'].' Department.');
		
        return json_encode([]);
	}
	
    function DeleteDepartment(Request $request){
        
		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'deletedepartment' => 'required|string|max:255',
        ]);

		DB::table('departments')->where('department', $data['deletedepartment'])->delete();
		
		ActivityLog::log()->save('Setting','You have successfully Deleted '.$data['deletedepartment'].' Department.');
	}
	
    function uploadpath(Request $request){
        
		if($request->role != 'admin'){
			return false;
        }

        $data = $request->validate([
            'uploadpath' => 'required|string|max:2048',
        ]);

        if($data['uploadpath'] == null){
            return json_encode(array('error' => 'Upload path field is empty'));
        }
        
		\Settings::set('uploadpath',$data['uploadpath']);
		
		ActivityLog::log()->save('Setting','You have set upload path to '.$data['uploadpath'].'.');
        
        return json_encode([]);
	}
	
}
