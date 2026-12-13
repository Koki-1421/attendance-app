<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminLoginRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

class AuthController extends Controller
{
    /**
     * 入力検証済みの会員登録処理をFortifyへ委譲する。
     *
     * @param RegisterRequest $request 会員登録リクエスト
     * @param RegisteredUserController $controller Fortifyの登録処理
     * @param CreatesNewUsers $creator ユーザー生成処理
     * @return RegisterResponse 会員登録レスポンス
     */
    public function register(
        RegisterRequest $request,
        RegisteredUserController $controller,
        CreatesNewUsers $creator
    ): RegisterResponse {
        return $controller->store($request, $creator);
    }

    /**
     * 一般ユーザーのログイン処理をFortifyへ委譲する。
     *
     * @param LoginRequest $request 一般ログインリクエスト
     * @param AuthenticatedSessionController $controller Fortifyの認証処理
     * @return mixed ログインレスポンス
     */
    public function login(
        LoginRequest $request,
        AuthenticatedSessionController $controller
    ): mixed {
        return $controller->store($request);
    }

    /**
     * 管理者のログイン処理をFortifyへ委譲する。
     *
     * @param AdminLoginRequest $request 管理者ログインリクエスト
     * @param AuthenticatedSessionController $controller Fortifyの認証処理
     * @return mixed ログインレスポンス
     */
    public function adminLogin(
        AdminLoginRequest $request,
        AuthenticatedSessionController $controller
    ): mixed {
        return $controller->store($request);
    }
}
