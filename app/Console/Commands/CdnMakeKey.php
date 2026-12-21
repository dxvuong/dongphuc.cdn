<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cdn:make-key')]
#[Description('Tạo chuỗi ngẫu nhiên để dùng làm CDN_API_KEYS / CDN_SIGNING_SECRET')]
class CdnMakeKey extends Command
{
    public function handle(): int
    {
        $this->line('CDN_API_KEYS='.bin2hex(random_bytes(32)));
        $this->line('CDN_SIGNING_SECRET='.bin2hex(random_bytes(32)));
        $this->newLine();
        $this->comment('Dán vào .env của bộ CDN, và cấu hình cùng giá trị ở web chính.');

        return self::SUCCESS;
    }
}
