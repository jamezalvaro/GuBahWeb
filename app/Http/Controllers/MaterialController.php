<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MaterialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Materials/Index', [
            'materials' => auth()->user()->materials()->select('id', 'name', 'quantity', 'price')->get(),
            'userRole'  => auth()->user()->role,
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        $user = $request->user();
        
        $user->materials()->delete();
        $user->materials()->createMany($request->validated('materials'));

        return redirect()->route('ideation.generate'); 
    }
}