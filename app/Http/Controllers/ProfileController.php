<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller {
    public function show(Request $req){
        return $req->user()->load('profile');
    }
    public function badges(Request $req){
        return $req->user()->badges;
    }
}
