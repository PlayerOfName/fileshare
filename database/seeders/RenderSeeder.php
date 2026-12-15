<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Category;
class RenderSeeder extends Seeder {
    public function run(): void {
        $password = getenv('ADMIN_PASSWORD');
        if (!$password || strlen($password) < 16) throw new \RuntimeException('Set ADMIN_PASSWORD (16+ characters)');
        DB::transaction(function () use ($password) {
            $tables = config('admin.database');
            $users = DB::table($tables['users_table']);
            $user = $users->where('username', 'admin')->first();
            if (!$user) {
                $id = $users->insertGetId(['username'=>'admin','name'=>'Administrator','password'=>Hash::make($password),'created_at'=>now(),'updated_at'=>now()]);
            } else { $id = $user->id; }
            $roles = DB::table($tables['roles_table']);
            $role = $roles->where('slug','administrator')->first();
            $rid = $role ? $role->id : $roles->insertGetId(['name'=>'Administrator','slug'=>'administrator','created_at'=>now(),'updated_at'=>now()]);
            DB::table($tables['role_users_table'])->updateOrInsert(['role_id'=>$rid,'user_id'=>$id], []);
            $permissions = DB::table($tables['permissions_table']);

            $permission = $permissions->where('slug', '*')->first();
            
            $pid = $permission ? $permission->id : $permissions->insertGetId([
                'name' => 'All permission',
                'slug' => '*',
                'http_method' => '',
                'http_path' => '*',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            DB::table($tables['role_permissions_table'])->updateOrInsert([
                'role_id' => $rid,
                'permission_id' => $pid,
            ], []);
            DB::table($tables['menu_table'])->updateOrInsert(['uri'=>'/'], ['parent_id'=>0,'order'=>1,'title'=>'Панель','icon'=>'fa-bar-chart','updated_at'=>now()]);
            $this->call(AdminMenuSeeder::class);
            foreach (['documents'=>'Документы','images'=>'Изображения','archives'=>'Архивы','media'=>'Аудио и видео','study'=>'Учебные материалы'] as $slug=>$name) Category::firstOrCreate(['slug'=>$slug],['name'=>$name]);
        });
    }
}
