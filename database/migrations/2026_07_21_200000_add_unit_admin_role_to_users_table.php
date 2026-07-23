<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add a third role: a unit admin manages clinical users within their own unit(s).
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','unit_admin','user') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        // Demote any unit admins so the value survives the narrowed enum.
        DB::table('users')->where('role', 'unit_admin')->update(['role' => 'user']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user'");
    }
};
