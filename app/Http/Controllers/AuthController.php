<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller {
    public function login(Request $req){
        $data = $req->validate(['email'=>'required|email','password'=>'required']);
        $user = User::where('email',$data['email'])->first();
        if(!$user || !Hash::check($data['password'],$user->password)){
          return response()->json(['message'=>'Invalid credentials'], 422);
        }
        $token = $user->createToken('api')->plainTextToken;
        $user->profile()->firstOrCreate([]);
        return response()->json(['token'=>$token,'user'=>$user->load('profile')]);
    }

    public function logout(Request $req){
        $req->user()->currentAccessToken()->delete();
        return response()->json(['ok'=>true]);
    }

    public function me(Request $req){
        return $req->user()->load('profile');
    }
}
