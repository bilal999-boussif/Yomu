<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('feedback')) {
            return;
        }

        Schema::table('feedback', function (Blueprint $table) {
            if (! Schema::hasColumn('feedback', 'subject')) {
                $table->string('subject')->nullable()->after('email');
            }
            if (! Schema::hasColumn('feedback', 'rating')) {
                $table->unsignedTinyInteger('rating')->nullable()->after('message');
            }
            if (! Schema::hasColumn('feedback', 'status')) {
                $table->string('status', 20)->default('pending')->after('rating');
            }
            if (! Schema::hasColumn('feedback', 'admin_reply')) {
                $table->text('admin_reply')->nullable()->after('status');
            }
        });

        if (Schema::hasColumn('feedback', 'is_read')) {
            DB::table('feedback')->where('is_read', true)->update(['status' => 'read']);
            Schema::table('feedback', function (Blueprint $table) {
                $table->dropColumn('is_read');
            });
        }

        DB::table('feedback')->whereNull('subject')->update(['subject' => 'Feedback']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('feedback')) {
            return;
        }

        if (! Schema::hasColumn('feedback', 'is_read')) {
            Schema::table('feedback', function (Blueprint $table) {
                $table->boolean('is_read')->default(false);
            });
            DB::table('feedback')->whereIn('status', ['read', 'resolved'])->update(['is_read' => true]);
        }

        Schema::table('feedback', function (Blueprint $table) {
            if (Schema::hasColumn('feedback', 'admin_reply')) {
                $table->dropColumn('admin_reply');
            }
            if (Schema::hasColumn('feedback', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('feedback', 'rating')) {
                $table->dropColumn('rating');
            }
            if (Schema::hasColumn('feedback', 'subject')) {
                $table->dropColumn('subject');
            }
        });
    }
};
