<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('excerpt', 500)->nullable();
            $table->string('status', 20)->default('draft');
            // no ON DELETE action: the application unlinks the posts of a deleted author with Eloquent, so that the
            // change is audited (a cascade made by the database fires no model event)
            $table->foreignId('author_id')->nullable()->constrained('authors');
            $table->foreignId('coauthor_id')->nullable()->constrained('authors');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
