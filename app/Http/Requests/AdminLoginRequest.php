<?php

namespace App\Http\Requests;

/**
 * 管理者ログイン時の入力検証を担当する。
 *
 * 入力ルールは一般ユーザーのログインと共通とする。
 * 管理者権限の確認はFortifyの認証処理で行う。
 */
class AdminLoginRequest extends LoginRequest
{
}
