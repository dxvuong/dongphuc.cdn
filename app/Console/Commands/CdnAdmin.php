<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('cdn:admin {email : Email đăng nhập} {--name=Admin : Tên hiển thị}')]
#[Description('Tạo tài khoản admin (hoặc đổi mật khẩu nếu email đã tồn tại)')]
class CdnAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $password = (string) $this->secret('Mật khẩu (ít nhất 8 ký tự)');
        $confirm = (string) $this->secret('Nhập lại mật khẩu');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['email' => 'required|email', 'password' => 'required|string|min:8|confirmed'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $exists = $user->exists;
        $user->name = $exists ? $user->name : $this->option('name');
        $user->password = $password; // tự hash qua cast 'hashed'
        $user->save();

        $this->info($exists ? "Đã đổi mật khẩu cho {$email}." : "Đã tạo tài khoản admin {$email}.");

        return self::SUCCESS;
    }
}
