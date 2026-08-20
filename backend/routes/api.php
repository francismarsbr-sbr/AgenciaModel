<?php

use App\Http\Controllers\Api\Admin\AdminBookingController;
use App\Http\Controllers\Api\Admin\AdminCategoriaController;
use App\Http\Controllers\Api\Admin\AdminCiudadController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminPaisController;
use App\Http\Controllers\Api\Admin\AdminServicioController;
use App\Http\Controllers\Api\Admin\AdminManualPaymentController;
use App\Http\Controllers\Api\Admin\AdminUsuarioController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PortafolioController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ManualPaymentReportController;
use App\Http\Controllers\Api\ModeloController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\ServicioController;
use App\Http\Controllers\Api\UbicacionController;
use App\Http\Controllers\Api\VideoSessionController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/password/verificar-email', [AuthController::class, 'verificarEmail']);
    Route::post('/password/recuperar', [AuthController::class, 'recuperarPassword']);

    Route::get('/paises', [UbicacionController::class, 'paises']);
    Route::get('/paises/{pais}/ciudades-estados', [UbicacionController::class, 'ciudadesEstados']);

    Route::get('/modelos', [ModeloController::class, 'index']);
    Route::get('/modelos/{modelo}/portafolio', [PortafolioController::class, 'publicIndex']);
    Route::get('/modelos/{modelo}', [ModeloController::class, 'show']);
    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::get('/servicios', [ServicioController::class, 'index']);

    // Webhooks de pasarelas (sin auth; validan firma en el controlador)
    Route::post('/webhooks/stripe', [PaymentWebhookController::class, 'stripe']);
    Route::post('/webhooks/paypal', [PaymentWebhookController::class, 'paypal']);
    Route::post('/webhooks/crypto', [PaymentWebhookController::class, 'crypto']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/portafolio', [PortafolioController::class, 'index']);
        Route::post('/portafolio', [PortafolioController::class, 'store']);
        Route::put('/portafolio/{portafolioItem}', [PortafolioController::class, 'update']);
        Route::delete('/portafolio/{portafolioItem}', [PortafolioController::class, 'destroy']);

        Route::put('/perfil', [ModeloController::class, 'updatePerfil']);
        Route::post('/disponibilidades', [ModeloController::class, 'storeDisponibilidad']);
        Route::delete('/disponibilidades/{disponibilidad}', [ModeloController::class, 'destroyDisponibilidad']);

        Route::get('/reservas', [ReservaController::class, 'index']);
        Route::post('/reservas', [ReservaController::class, 'store']);
        Route::patch('/reservas/{reserva}/estatus', [ReservaController::class, 'updateStatus']);

        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::post('/bookings/from-reserva/{reserva}', [BookingController::class, 'fundFromReserva']);
        Route::post('/bookings/{booking}/accept', [BookingController::class, 'accept']);
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::post('/bookings/{booking}/in-progress', [BookingController::class, 'markInProgress']);
        Route::post('/bookings/{booking}/verify', [BookingController::class, 'verify']);
        Route::post('/bookings/{booking}/dispute', [BookingController::class, 'dispute']);

        Route::get('/wallet', [WalletController::class, 'show']);
        Route::get('/wallet/historial', [WalletController::class, 'historial']);
        Route::get('/wallet/gateways', [WalletController::class, 'gateways']);
        Route::post('/wallet/deposits', [WalletController::class, 'initiateDeposit']);
        Route::post('/wallet/deposits/manual', [ManualPaymentReportController::class, 'store']);
        Route::get('/wallet/deposits/manual', [ManualPaymentReportController::class, 'index']);
        Route::post('/wallet/pagar/{reserva}', [WalletController::class, 'pagarReserva']);

        Route::get('/video-sessions', [VideoSessionController::class, 'index']);
        Route::post('/video-sessions', [VideoSessionController::class, 'store']);
        Route::get('/video-sessions/{videoSession}', [VideoSessionController::class, 'show']);
        Route::post('/video-sessions/{videoSession}/start', [VideoSessionController::class, 'start']);
        Route::post('/video-sessions/{videoSession}/end', [VideoSessionController::class, 'end']);
        Route::post('/video-sessions/{videoSession}/cancel', [VideoSessionController::class, 'cancel']);
        Route::post('/video-sessions/{videoSession}/tip', [VideoSessionController::class, 'tip']);
        Route::post('/video-sessions/{videoSession}/react', [VideoSessionController::class, 'react']);
        Route::post('/video-sessions/{videoSession}/signal', [VideoSessionController::class, 'signal']);
        Route::post('/video-sessions/{videoSession}/heartbeat', [VideoSessionController::class, 'heartbeat']);

        Route::prefix('admin')->middleware('admin')->group(function () {
            Route::get('/stats', [AdminDashboardController::class, 'stats']);

            Route::get('/paises', [AdminPaisController::class, 'index']);
            Route::post('/paises', [AdminPaisController::class, 'store']);
            Route::put('/paises/{pais}', [AdminPaisController::class, 'update']);
            Route::delete('/paises/{pais}', [AdminPaisController::class, 'destroy']);

            Route::get('/ciudades', [AdminCiudadController::class, 'index']);
            Route::post('/ciudades', [AdminCiudadController::class, 'store']);
            Route::put('/ciudades/{ciudad}', [AdminCiudadController::class, 'update']);
            Route::delete('/ciudades/{ciudad}', [AdminCiudadController::class, 'destroy']);

            Route::get('/categorias', [AdminCategoriaController::class, 'index']);
            Route::post('/categorias', [AdminCategoriaController::class, 'store']);
            Route::put('/categorias/{categoria}', [AdminCategoriaController::class, 'update']);
            Route::delete('/categorias/{categoria}', [AdminCategoriaController::class, 'destroy']);

            Route::get('/servicios', [AdminServicioController::class, 'index']);
            Route::post('/servicios', [AdminServicioController::class, 'store']);
            Route::put('/servicios/{servicio}', [AdminServicioController::class, 'update']);
            Route::delete('/servicios/{servicio}', [AdminServicioController::class, 'destroy']);

            Route::get('/usuarios', [AdminUsuarioController::class, 'index']);
            Route::get('/roles', [AdminUsuarioController::class, 'roles']);
            Route::post('/usuarios', [AdminUsuarioController::class, 'store']);
            Route::put('/usuarios/{usuario}', [AdminUsuarioController::class, 'update']);
            Route::delete('/usuarios/{usuario}', [AdminUsuarioController::class, 'destroy']);

            Route::get('/manual-payments', [AdminManualPaymentController::class, 'index']);
            Route::post('/manual-payments/{report}/approve', [AdminManualPaymentController::class, 'approve']);
            Route::post('/manual-payments/{report}/reject', [AdminManualPaymentController::class, 'reject']);

            Route::get('/bookings', [AdminBookingController::class, 'index']);
            Route::post('/bookings/{booking}/resolve', [AdminBookingController::class, 'resolve']);
        });
    });
});
