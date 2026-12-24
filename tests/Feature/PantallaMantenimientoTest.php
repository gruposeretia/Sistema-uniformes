<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

it('muestra la pantalla de mantenimiento en español cuando el sistema responde 503', function () {
    Route::get('/prueba-mantenimiento', fn () => abort(503));

    $this->get('/prueba-mantenimiento')
        ->assertStatus(503)
        ->assertSee('Estamos mejorando el sistema')
        ->assertSee('Volver a intentar');
});

it('la pantalla de mantenimiento no depende de la base de datos ni de los archivos compilados', function () {
    DB::enableQueryLog();

    $html = view('errors.503')->render();

    expect(DB::getQueryLog())->toBeEmpty()
        ->and($html)->not->toContain('/build/');
});
