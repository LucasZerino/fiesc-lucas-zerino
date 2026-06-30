<?php

declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\AvailabilityController;
use App\Controllers\ScheduleController;
use App\Controllers\AppointmentController;
use App\Controllers\HorarioController;

/**
 * Rotas da API (todas retornam JSON). Prefixo /api.
 * As regras de perfil são aplicadas dentro de cada controller via Auth (JWT).
 */
return function (Router $router): void {

    // Autenticação
    $auth = new AuthController();
    $router->post('/api/login',  [$auth, 'login']);
    $router->get('/api/me',      [$auth, 'me']);

    // Módulo de Usuários (RQF1)
    $users = new UserController();
    $router->get('/api/users',            [$users, 'index']);
    $router->get('/api/users/{id}',       [$users, 'show']);
    $router->post('/api/users',           [$users, 'store']);
    $router->put('/api/users/{id}',       [$users, 'update']);
    $router->delete('/api/users/{id}',    [$users, 'destroy']);

    // Apoio: lista de atendentes para selects do frontend
    $router->get('/api/atendentes',       [$users, 'atendentes']);

    // Módulo de Agendamentos (RQF2)
    $availability = new AvailabilityController();
    $router->get('/api/availability',     [$availability, 'index']);
    $router->post('/api/availability',    [$availability, 'store']);

    $schedule = new ScheduleController();
    $router->get('/api/schedule/available', [$schedule, 'available']);

    // Agendar: cria/cancela uma reserva, ocupando/liberando o horário (RQF 2.3)
    $appointments = new AppointmentController();
    $router->post('/api/appointments',         [$appointments, 'store']);
    $router->delete('/api/appointments/{id}',  [$appointments, 'destroy']);

    // Catálogo de horários (slots) - gestão pelo admin via API (Decisão #2)
    $horarios = new HorarioController();
    $router->get('/api/horarios',         [$horarios, 'index']);
    $router->post('/api/horarios',        [$horarios, 'store']);
    $router->put('/api/horarios/{id}',    [$horarios, 'update']);
    $router->delete('/api/horarios/{id}', [$horarios, 'destroy']);
};
