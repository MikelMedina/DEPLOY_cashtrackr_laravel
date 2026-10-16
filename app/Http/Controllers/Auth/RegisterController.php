<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\SignupRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Mockery\Mock;

#[Middleware('guest')]
class RegisterController extends Controller
{
    public function index()
    {
        return view('auth.register');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SignupRequest $request)
    {
        $data = $request->validated(); 

        $user = User::create($data);
        
        event(new Registered($user));

        Auth::login($user);
        
        return redirect()->route('verification.notice');
    }
}
