<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if ($user = auth()->user()) {
        $target = $user->isStudent()
            ? '/student/dashboard'
            : ($user->isLibrarian() ? '/librarian/dashboard' : '/admin/dashboard');

        return redirect($target);
    }

    return redirect('/login');
});

// Each role/module owns its own route file to keep parallel work conflict-free.
require __DIR__.'/auth.php';
require __DIR__.'/catalog.php';
require __DIR__.'/circulation.php';
require __DIR__.'/reports.php';
