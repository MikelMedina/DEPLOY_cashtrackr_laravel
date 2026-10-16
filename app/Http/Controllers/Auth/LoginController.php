<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\SignInRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('auth.login');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SignInRequest $request)
    {
        $data = $request->validated();

        if(!Auth::attempt($data, true)) {
            return back()->with('error', 'Credenciales Incorrectas');
        }

        return redirect()->route('dashboard');
    }

}
