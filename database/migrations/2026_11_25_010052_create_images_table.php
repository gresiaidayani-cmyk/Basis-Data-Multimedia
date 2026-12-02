public function up(): void
{
    Schema::table('images', function (Blueprint $table) {
        $table->json('features')->nullable();
    });
}

public function down(): void
{
    Schema::table('images', function (Blueprint $table) {
        $table->dropColumn('features');
    });
}