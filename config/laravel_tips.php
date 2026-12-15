<?php

return [
    'categories' => [
        'api' => [
            'title' => 'API & HTTP Client',
            'description' => 'Gọi dịch vụ ngoài có timeout, retry và xử lý status rõ ràng.',
        ],
        'auth' => [
            'title' => 'Authentication',
            'description' => 'Áp dụng identity và authorization đúng boundary.',
        ],
        'cache' => [
            'title' => 'Cache',
            'description' => 'Giảm latency mà vẫn kiểm soát freshness và dữ liệu cũ.',
        ],
        'console' => [
            'title' => 'Artisan & Scheduling',
            'description' => 'Viết lệnh và lịch chạy có thể phục hồi khi nhiều instance cùng hoạt động.',
        ],
        'container' => [
            'title' => 'Service Container',
            'description' => 'Bind dependency theo consumer và giữ cấu hình tại composition boundary.',
        ],
        'eloquent' => [
            'title' => 'Eloquent',
            'description' => 'Truy vấn quan hệ, chọn dữ liệu cần dùng và phát hiện lỗi tải dữ liệu.',
        ],
        'database' => [
            'title' => 'Database',
            'description' => 'Ghi dữ liệu an toàn, xử lý tập lớn và phối hợp transaction với side effect.',
        ],
        'factories' => [
            'title' => 'Factories',
            'description' => 'Tạo fixture có trạng thái và quan hệ dễ đọc trong test/seed.',
        ],
        'filesystem' => [
            'title' => 'Filesystem',
            'description' => 'Chọn disk theo request mà không trộn cấu hình runtime vào code nghiệp vụ.',
        ],
        'helpers' => [
            'title' => 'Helpers',
            'description' => 'Dùng helper cho ý nghĩa cụ thể, tránh làm mất lỗi hoặc dữ liệu.',
        ],
        'mail' => [
            'title' => 'Mail & Notifications',
            'description' => 'Gửi thông báo tới recipient tạm thời với policy rõ ràng.',
        ],
        'migrations' => [
            'title' => 'Migrations & Indexes',
            'description' => 'Thiết kế schema theo query thực tế và rollout an toàn.',
        ],
        'routing' => [
            'title' => 'Routing',
            'description' => 'Giữ URL, route binding và quyền truy cập nhất quán.',
        ],
        'validation' => [
            'title' => 'Validation',
            'description' => 'Đưa dữ liệu đã kiểm tra qua boundary và bảo vệ thao tác cập nhật.',
        ],
        'queue' => [
            'title' => 'Queue',
            'description' => 'Giảm payload không cần thiết và tránh xử lý trùng job.',
        ],
        'errors' => [
            'title' => 'Exception Handling',
            'description' => 'Phân biệt exception cần báo cáo, cần chuyển đổi và cần bỏ qua có chủ đích.',
        ],
        'testing' => [
            'title' => 'Testing',
            'description' => 'Kiểm tra contract HTTP và trạng thái persistence có ý nghĩa.',
        ],
        'views' => [
            'title' => 'Blade Views',
            'description' => 'Giữ template dễ đọc bằng component, loop metadata và class có điều kiện.',
        ],
        'collections' => [
            'title' => 'Collections',
            'description' => 'Chọn cách duyệt dữ liệu phù hợp với kích thước và cách cập nhật.',
        ],
    ],

    'items' => [
        [
            'slug' => 'eager-load-chi-cac-cot-can-thiet',
            'title' => 'Eager load quan hệ với đúng các cột cần dùng',
            'category' => 'eloquent',
            'summary' => 'Giảm dữ liệu đọc và bộ nhớ khi màn hình chỉ cần một phần thuộc tính của model liên quan.',
            'explanation' => 'Khi danh sách bài viết chỉ hiển thị tên tác giả, tải toàn bộ cột của mọi tác giả là không cần thiết. Eager load giúp tránh N+1; danh sách cột giúp giới hạn dữ liệu được hydrate. Giữ khóa chính của model liên quan và khóa ngoại trên model gốc để Eloquent ghép các bản ghi đúng.',
            'pitfall' => 'Nếu bỏ `author_id` khỏi truy vấn `posts`, hoặc bỏ `id` khỏi truy vấn `authors`, Eloquent có thể không ghép được quan hệ. Eager loading giảm số query, nhưng không thay index phù hợp hay giới hạn số bản ghi.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->select(['id', 'author_id', 'title', 'published_at'])
    ->with(['author:id,name'])
    ->latest('published_at')
    ->paginate(20);
PHP,
            'keywords' => ['eager loading', 'n+1', 'relationship', 'select', 'memory'],
        ],
        [
            'slug' => 'loc-theo-quan-he-voi-whererelation',
            'title' => 'Dùng whereRelation cho điều kiện quan hệ đơn giản',
            'category' => 'eloquent',
            'summary' => 'Lọc model cha theo một điều kiện trên quan hệ mà không hydrate quan hệ đó.',
            'explanation' => '`whereRelation` làm truy vấn theo quan hệ gọn hơn khi chỉ cần một predicate. Nó phù hợp cho điều kiện đơn như trạng thái duyệt; nếu cần nhiều điều kiện, nhóm OR phức tạp hoặc điều khiển sâu query, `whereHas` thường thể hiện ý định rõ hơn.',
            'pitfall' => 'Lọc theo quan hệ không đồng nghĩa quan hệ đã được eager load. Nếu view sau đó truy cập `$post->comments`, vẫn có thể phát sinh N+1. Thêm `with()` riêng khi cần dùng dữ liệu quan hệ trong kết quả.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->whereRelation('comments', 'is_approved', '=', true)
    ->with('author:id,name')
    ->get();
PHP,
            'keywords' => ['whereRelation', 'whereHas', 'relationship', 'query'],
        ],
        [
            'slug' => 'bat-canh-bao-lazy-loading-trong-development',
            'title' => 'Phát hiện lazy loading ngoài dự kiến',
            'category' => 'eloquent',
            'summary' => 'Biến truy cập quan hệ thiếu eager loading thành lỗi dễ thấy trong môi trường phát triển.',
            'explanation' => 'N+1 thường xuất hiện khi code xử lý từng model rồi mới truy cập relation. Bật guard giúp tìm đúng call site thay vì chỉ nhìn thấy query count tăng trong production. Chỉ bật chế độ nghiêm ngặt ở môi trường phù hợp để không làm gián đoạn request đang chạy ngoài production.',
            'pitfall' => 'Bật guard không tự sửa query; cần thêm eager loading hoặc đổi cách lấy dữ liệu ở đúng endpoint. Những đường code ít chạy vẫn cần test theo response/resource thực tế.',
            'code' => <<<'PHP'
use Illuminate\Database\Eloquent\Model;

public function boot(): void
{
    Model::preventLazyLoading(! $this->app->isProduction());
}
PHP,
            'keywords' => ['lazy loading', 'n+1', 'preventLazyLoading', 'performance'],
        ],
        [
            'slug' => 'dung-withcount-thay-vi-dem-bang-php',
            'title' => 'Dùng withCount khi chỉ cần số lượng quan hệ',
            'category' => 'eloquent',
            'summary' => 'Lấy aggregate trong query thay vì tải toàn bộ collection chỉ để gọi count.',
            'explanation' => 'Nếu giao diện cần số bình luận, `withCount` trả thêm thuộc tính aggregate trên mỗi model. Database thực hiện phép đếm, ứng dụng không cần hydrate mọi comment để bỏ chúng ngay sau đó. Có thể giới hạn aggregate theo cùng điều kiện nghiệp vụ.',
            'pitfall' => 'Aggregate vẫn có chi phí và cần index phù hợp khi bảng lớn. Nếu đã dùng `select()`, gọi `withCount()` sau `select()` để không làm mất thuộc tính aggregate.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->select(['id', 'title'])
    ->withCount(['comments' => fn ($query) => $query->where('is_approved', true)])
    ->get();

foreach ($posts as $post) {
    echo $post->comments_count;
}
PHP,
            'keywords' => ['withCount', 'aggregate', 'count', 'relationship'],
        ],
        [
            'slug' => 'upsert-voi-unique-key-o-database',
            'title' => 'Dùng upsert cho đồng bộ theo lô',
            'category' => 'database',
            'summary' => 'Gộp insert/update theo khóa nghiệp vụ trong một thao tác database.',
            'explanation' => '`upsert` hữu ích cho import hoặc đồng bộ snapshot khi mỗi dòng được định danh bằng khóa ổn định. Database xử lý xung đột theo unique key, tránh vòng lặp select rồi insert/update từng dòng. Chia input thành batch để kiểm soát kích thước câu lệnh và transaction.',
            'pitfall' => 'Các cột định danh phải được bảo vệ bằng unique index thật trong schema; nếu không, hai request đồng thời vẫn có thể tạo bản ghi trùng. Cú pháp và hành vi conflict phụ thuộc database driver; kiểm tra engine production trước khi dựa vào nó.',
            'code' => <<<'PHP'
DB::table('inventory_prices')->upsert(
    [
        ['sku' => 'A-100', 'warehouse_id' => 3, 'price' => 125000],
        ['sku' => 'B-200', 'warehouse_id' => 3, 'price' => 89000],
    ],
    uniqueBy: ['sku', 'warehouse_id'],
    update: ['price'],
);
PHP,
            'keywords' => ['upsert', 'unique index', 'bulk import', 'concurrency'],
        ],
        [
            'slug' => 'dispatch-job-sau-khi-transaction-commit',
            'title' => 'Dispatch job sau khi transaction commit',
            'category' => 'database',
            'summary' => 'Tránh worker đọc dữ liệu trước khi transaction tạo dữ liệu đó hoàn tất.',
            'explanation' => 'Worker có thể chạy rất nhanh ngay sau dispatch. Nếu job được đưa vào queue trước khi transaction commit, worker dùng connection khác có thể chưa nhìn thấy order vừa tạo. `afterCommit()` trì hoãn enqueue đến khi transaction thành công; khi rollback, job không được dispatch.',
            'pitfall' => 'Đây không phải distributed transaction giữa database và queue. Hệ thống vẫn cần retry, idempotency và outbox nếu yêu cầu không mất event khi process chết đúng khoảng giữa commit và publish.',
            'code' => <<<'PHP'
DB::transaction(function () use ($data) {
    $order = Order::create($data);

    SendOrderReceipt::dispatch($order->id)->afterCommit();
});
PHP,
            'keywords' => ['transaction', 'afterCommit', 'queue', 'race condition', 'outbox'],
        ],
        [
            'slug' => 'chunkbyid-khi-vua-duyet-vua-cap-nhat',
            'title' => 'Dùng chunkById khi cập nhật tập dữ liệu đang duyệt',
            'category' => 'database',
            'summary' => 'Duyệt theo khóa tăng dần để tránh offset bị dịch chuyển khi các dòng được cập nhật.',
            'explanation' => 'Offset pagination có thể bỏ qua hoặc xử lý lặp dòng nếu mỗi batch cập nhật điều kiện lọc hoặc xóa record. `chunkById` tiếp tục từ khóa lớn nhất đã đọc, phù hợp cho backfill và tác vụ bảo trì trên tập dữ liệu lớn.',
            'pitfall' => 'Cột phân trang cần ổn định và có index. Nếu query có điều kiện OR, nhóm điều kiện trong closure để predicate khóa ID luôn được áp dụng đúng. Chạy batch có giới hạn và checkpoint nếu job cần resume sau lỗi.',
            'code' => <<<'PHP'
User::query()
    ->whereNull('normalized_email')
    ->chunkById(500, function ($users): void {
        foreach ($users as $user) {
            $user->update([
                'normalized_email' => strtolower($user->email),
            ]);
        }
    });
PHP,
            'keywords' => ['chunkById', 'batch', 'backfill', 'offset pagination'],
        ],
        [
            'slug' => 'scoped-route-model-binding-cho-resource-con',
            'title' => 'Giới hạn route model binding theo resource cha',
            'category' => 'routing',
            'summary' => 'Đảm bảo resource lồng nhau được resolve qua quan hệ của resource cha.',
            'explanation' => 'Với URL `/users/{user}/posts/{post}`, scoped binding yêu cầu post thuộc user đã resolve thay vì tìm post độc lập chỉ theo ID. Điều này giảm lỗi truy cập nhầm resource do IDOR ở tầng routing.',
            'pitfall' => 'Scoped binding không thay policy. Vẫn kiểm tra người dùng hiện tại có quyền thao tác với user/post đó; tên quan hệ cần khớp convention hoặc khai báo rõ trong route.',
            'code' => <<<'PHP'
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/users/{user}/posts/{post}', [PostController::class, 'show'])
    ->scopeBindings()
    ->name('users.posts.show');
PHP,
            'keywords' => ['route model binding', 'scopeBindings', 'IDOR', 'authorization'],
        ],
        [
            'slug' => 'route-group-prefix-va-name-prefix',
            'title' => 'Đặt prefix URL và route name theo cùng một module',
            'category' => 'routing',
            'summary' => 'Giữ route của một khu vực ứng dụng nhất quán mà không hard-code URL trong view.',
            'explanation' => 'Route group cho phép gom middleware, URL prefix và name prefix tại cùng một ranh giới. Khi URL thay đổi, controller/view vẫn gọi route name thay vì lặp chuỗi path ở nhiều nơi.',
            'pitfall' => 'Name prefix được nối nguyên văn; nhớ dấu chấm cuối như `admin.`. Middleware của group chỉ áp dụng cho routes nằm bên trong group, không tự bảo vệ route tương tự khai báo ở chỗ khác.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Route;

Route::prefix('account')
    ->name('account.')
    ->middleware('auth')
    ->group(function (): void {
        Route::view('/dashboard', 'dashboard')->name('dashboard');
    });

route('account.dashboard');
PHP,
            'keywords' => ['route group', 'prefix', 'named route', 'middleware'],
        ],
        [
            'slug' => 'chi-lay-du-lieu-da-validate-tu-form-request',
            'title' => 'Chỉ đưa dữ liệu đã validate vào command',
            'category' => 'validation',
            'summary' => 'Tách toàn bộ request input khỏi dữ liệu hợp lệ được phép ghi.',
            'explanation' => 'Form Request gom authorization và validation tại HTTP boundary. Dùng `validated()` để truyền đúng tập field đã khai báo sang service/action, tránh mass assignment từ các field client tự thêm như `is_admin` hoặc `owner_id`.',
            'pitfall' => 'Validation không thay authorization và không tự chuẩn hóa mọi business invariant. Nếu một field được phép nhận nhưng không nên cập nhật trong một use case, dùng DTO/allowlist riêng cho command đó.',
            'code' => <<<'PHP'
public function update(UpdateProfileRequest $request, User $user): RedirectResponse
{
    $this->authorize('update', $user);

    $user->update($request->validated());

    return to_route('profile.edit');
}
PHP,
            'keywords' => ['Form Request', 'validated', 'mass assignment', 'authorization'],
        ],
        [
            'slug' => 'unique-validation-ignore-model',
            'title' => 'Bỏ qua bản ghi hiện tại khi validate unique',
            'category' => 'validation',
            'summary' => 'Cho phép giữ giá trị hiện có khi cập nhật mà vẫn phát hiện xung đột với bản ghi khác.',
            'explanation' => 'Khi cập nhật email, rule unique cần bỏ qua model hiện tại; nếu truyền ID do client gửi vào `ignore`, caller có thể thao túng phạm vi bỏ qua. Truyền model đã được resolve và authorize từ route binding.',
            'pitfall' => 'Giữ unique index ở database để chống race condition giữa validation và insert/update. Validation thân thiện với người dùng nhưng không đảm bảo uniqueness dưới concurrency.',
            'code' => <<<'PHP'
use Illuminate\Validation\Rule;

public function rules(): array
{
    return [
        'email' => [
            'required',
            'email',
            Rule::unique('users', 'email')->ignore($this->route('user')),
        ],
    ];
}
PHP,
            'keywords' => ['validation', 'unique', 'Rule::unique', 'race condition'],
        ],
        [
            'slug' => 'khong-serialize-quan-he-khong-can-thiet-vao-job',
            'title' => 'Không serialize quan hệ không cần thiết vào job',
            'category' => 'queue',
            'summary' => 'Giảm payload và tránh vô tình tải lại cả object graph khi worker xử lý job.',
            'explanation' => 'Model được đưa vào job có thể mang theo quan hệ đã load, làm payload lớn và khiến worker hydrate nhiều dữ liệu không dùng. Attribute `WithoutRelations` giữ model nhưng bỏ các relation khỏi serialization.',
            'pitfall' => 'Job nên mang ID hoặc snapshot tối thiểu khi cần kiểm soát dữ liệu tại thời điểm dispatch. Nếu business yêu cầu dữ liệu nhất quán theo thời điểm tạo job, reload model hiện tại có thể cho kết quả khác; hãy lưu snapshot có chủ đích.',
            'code' => <<<'PHP'
use App\Models\Podcast;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\WithoutRelations;

class ProcessPodcast implements ShouldQueue
{
    use Queueable;

    public function __construct(
        #[WithoutRelations]
        public Podcast $podcast,
    ) {}
}
PHP,
            'keywords' => ['queue', 'WithoutRelations', 'serialization', 'payload'],
        ],
        [
            'slug' => 'unique-job-can-lock-cung-cache-chia-se',
            'title' => 'Dùng unique job để giảm enqueue trùng',
            'category' => 'queue',
            'summary' => 'Ngăn nhiều request tạo cùng một loại job đang chờ xử lý.',
            'explanation' => '`ShouldBeUnique` dùng lock để tránh enqueue job có cùng `uniqueId` trong khoảng hiệu lực. Phù hợp cho tác vụ có thể gộp như refresh cache hoặc đồng bộ một resource; không phải cơ chế exactly-once cho side effect.',
            'pitfall' => 'Các worker và web process phải dùng cache store hỗ trợ atomic lock và nhìn thấy cùng lock. Job vẫn có thể chạy lại sau crash/retry; xử lý nghiệp vụ cần idempotent và unique constraint nơi ghi dữ liệu.',
            'code' => <<<'PHP'
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RebuildSearchIndex implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 1800;

    public function __construct(public int $tenantId) {}

    public function uniqueId(): string
    {
        return 'search-index:tenant:'.$this->tenantId;
    }
}
PHP,
            'keywords' => ['ShouldBeUnique', 'queue', 'idempotency', 'atomic lock'],
        ],
        [
            'slug' => 'test-authorization-bang-http-test',
            'title' => 'Kiểm tra quyền qua HTTP boundary',
            'category' => 'testing',
            'summary' => 'Kiểm tra status và side effect cùng lúc thay vì chỉ gọi policy riêng lẻ.',
            'explanation' => 'Feature test xác nhận route, middleware, model binding và policy hoạt động cùng nhau. Với request bị từ chối, kiểm tra database không đổi giúp bắt lỗi authorization đặt sau thao tác ghi.',
            'pitfall' => 'Tạo fixture thể hiện ít nhất owner và non-owner. Kiểm tra response code theo contract của ứng dụng; không biến test thành phụ thuộc vào implementation nội bộ của policy.',
            'code' => <<<'PHP'
public function test_user_cannot_update_another_users_post(): void
{
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $post = Post::factory()->for($owner)->create(['title' => 'Original']);

    $this->actingAs($otherUser)
        ->put(route('posts.update', $post), ['title' => 'Changed'])
        ->assertForbidden();

    $this->assertDatabaseHas('posts', [
        'id' => $post->id,
        'title' => 'Original',
    ]);
}
PHP,
            'keywords' => ['feature test', 'authorization', 'assertForbidden', 'database'],
        ],
        [
            'slug' => 'assert-database-sau-khi-thuc-thi-request',
            'title' => 'Assert trạng thái database sau request',
            'category' => 'testing',
            'summary' => 'Xác nhận request tạo đúng record và các field nhạy cảm giữ đúng giá trị.',
            'explanation' => 'Kiểm tra status 201 chưa chứng minh dữ liệu được lưu đúng. `assertDatabaseHas` kiểm tra persistence qua database test, có thể kết hợp với field không được phép thay đổi để bảo vệ mass assignment boundary.',
            'pitfall' => 'Chỉ assert các cột có ý nghĩa của contract; tránh snapshot toàn bộ record khiến test dễ vỡ khi thêm metadata không liên quan. Dùng factory tạo dữ liệu phân biệt giữa giá trị hợp lệ và field client cố gắng chèn.',
            'code' => <<<'PHP'
$this->actingAs($user)
    ->postJson('/api/profile', [
        'display_name' => 'An Nguyen',
        'is_admin' => true,
    ])
    ->assertCreated();

$this->assertDatabaseHas('profiles', [
    'user_id' => $user->id,
    'display_name' => 'An Nguyen',
    'is_admin' => false,
]);
PHP,
            'keywords' => ['assertDatabaseHas', 'HTTP test', 'mass assignment', 'persistence'],
        ],
        [
            'slug' => 'lazybyid-cho-duyet-tap-du-lieu-lon',
            'title' => 'Duyệt tập dữ liệu lớn bằng lazyById',
            'category' => 'collections',
            'summary' => 'Xử lý tuần tự theo batch khi không cần giữ toàn bộ collection trong memory.',
            'explanation' => '`lazyById` lấy dữ liệu từng phần và trả `LazyCollection`, giúp consumer xử lý tuần tự mà không hydrate toàn bộ bảng cùng lúc. Dùng khi export hoặc backfill có thể xử lý từng record độc lập.',
            'pitfall' => 'Lazy không có nghĩa luôn dùng O(1): consumer có thể tích lũy kết quả, relation có thể được eager load, và driver/runtime vẫn có overhead. Chọn batch size, index và giới hạn concurrency theo DB budget.',
            'code' => <<<'PHP'
User::query()
    ->where('is_active', true)
    ->lazyById(500)
    ->each(function (User $user): void {
        // Ghi từng dòng ra stream hoặc xử lý bounded work.
    });
PHP,
            'keywords' => ['lazyById', 'LazyCollection', 'memory', 'batch processing'],
        ],
        [
            'slug' => 'tranh-tich-luy-ket-qua-khi-dung-lazy-collection',
            'title' => 'Giữ pipeline LazyCollection ở dạng tuần tự',
            'category' => 'collections',
            'summary' => 'Trì hoãn materialize collection đến khi thật sự cần kết quả trong memory.',
            'explanation' => 'Các phép `map`/`filter` trên lazy pipeline có thể xử lý từng item. Materialize toàn bộ bằng `all()`, `collect()` hoặc gom vào array sẽ làm mất lợi ích bộ nhớ. Đây là lựa chọn cho stream dài, không phải tối ưu mặc định cho mọi collection nhỏ.',
            'pitfall' => 'Một số thao tác cần nhìn toàn bộ tập hoặc nhiều lượt duyệt sẽ materialize/không phù hợp với stream. Kiểm tra semantics của operation và đảm bảo nguồn dữ liệu được đọc theo thứ tự ổn định.',
            'code' => <<<'PHP'
$emails = User::query()
    ->whereNotNull('email')
    ->lazyById(500)
    ->filter(fn (User $user) => $user->email_verified_at !== null)
    ->map(fn (User $user) => strtolower($user->email));

foreach ($emails as $email) {
    // Gửi hoặc ghi theo luồng, không gom tất cả email vào một array.
}
PHP,
            'keywords' => ['LazyCollection', 'lazyById', 'stream', 'memory'],
        ],
        [
            'slug' => 'retry-http-get-voi-timeout-co-gioi-han',
            'title' => 'Retry HTTP GET với timeout có giới hạn',
            'category' => 'api',
            'summary' => 'Thêm retry cho request đọc có thể lặp lại, nhưng luôn giới hạn tổng thời gian chờ.',
            'explanation' => 'Retry giúp vượt lỗi mạng tạm thời khi gọi dịch vụ ngoài. Đặt timeout cho từng lần gọi và giới hạn số lần retry để một dependency chậm không giữ worker vô hạn. Dùng retry cho GET idempotent trước; mutation cần idempotency key hoặc contract retry riêng.',
            'pitfall' => 'Retry khuếch đại tải khi downstream đang quá tải. Chọn backoff phù hợp, quan sát latency/error rate và không retry mọi lỗi 4xx như thể đó là lỗi tạm thời.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Http;

$response = Http::timeout(4)
    ->retry(2, 200)
    ->acceptJson()
    ->get($endpoint, ['account' => $accountId])
    ->throw();

$payload = $response->json();
PHP,
            'keywords' => ['HTTP client', 'retry', 'timeout', 'idempotency', 'backoff'],
        ],
        [
            'slug' => 'gan-bearer-token-bang-withtoken',
            'title' => 'Gắn bearer token bằng withToken',
            'category' => 'api',
            'summary' => 'Để HTTP client tạo Authorization header thay vì tự nối chuỗi header.',
            'explanation' => '`withToken` đặt bearer token theo đúng cấu trúc header và có thể kết hợp với `acceptJson`, timeout cùng retry policy cho từng integration. Tạo request theo từng lần gọi hoặc factory cấu hình rõ để tránh token của tenant này rò sang request khác.',
            'pitfall' => 'Không log request headers hoặc token. Chỉ gửi token qua TLS và giới hạn audience/scope theo API đích; không đặt bearer token trong query string.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Http;

$response = Http::withToken($accessToken)
    ->acceptJson()
    ->timeout(5)
    ->get($endpoint)
    ->throw();
PHP,
            'keywords' => ['withToken', 'bearer token', 'HTTP client', 'authorization'],
        ],
        [
            'slug' => 'tu-choi-403-nhu-404-cho-resource-can-giau',
            'title' => 'Trả 404 khi cần che sự tồn tại của resource',
            'category' => 'auth',
            'summary' => 'Dùng authorization response có chủ đích khi việc tiết lộ resource tồn tại tạo rủi ro.',
            'explanation' => 'Policy thường trả 403 để nói caller đã xác thực nhưng không có quyền. Với resource mà việc xác nhận tồn tại có thể làm lộ thông tin, Laravel cho phép trả `denyAsNotFound()`. Quyết định này thuộc threat model và contract API, không phải cách thay mọi lỗi phân quyền.',
            'pitfall' => '404 không thay authorization check; vẫn phải kiểm tra owner/tenant trước khi trả dữ liệu. Giữ log nội bộ đủ để điều tra mà không tiết lộ ID hoặc thông tin nhạy cảm cho caller.',
            'code' => <<<'PHP'
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

Gate::define('view-invoice', function (User $user, Invoice $invoice) {
    return $user->account_id === $invoice->account_id
        ? Response::allow()
        : Response::denyAsNotFound();
});
PHP,
            'keywords' => ['authorization', 'policy', 'denyAsNotFound', 'IDOR'],
        ],
        [
            'slug' => 'cache-flexible-stale-while-revalidate',
            'minimum_laravel' => '11.23',
            'title' => 'Dùng cache flexible cho dữ liệu chấp nhận stale ngắn hạn',
            'category' => 'cache',
            'summary' => 'Trả dữ liệu cache cũ trong cửa sổ ngắn trong khi làm mới giá trị hết hạn mềm.',
            'explanation' => '`Cache::flexible` nhận hai mốc: thời gian fresh và thời gian stale tối đa. Trong khoảng stale, request có thể nhận dữ liệu cũ trong lúc callback refresh được xử lý theo cơ chế defer của framework. Hữu ích cho dashboard hoặc danh mục không yêu cầu read-after-write tuyệt đối.',
            'pitfall' => 'Không dùng cho quyền truy cập, số dư, giá cần chính xác hoặc dữ liệu có thể thu hồi khẩn cấp. Cần xác định behavior khi refresh lỗi, cache store hỗ trợ lock ra sao và cách invalidation sau mutation.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Cache;

$summary = Cache::flexible('dashboard:'.$tenantId, [10, 60], function () use ($tenantId) {
    return DashboardSummary::forTenant($tenantId);
});
PHP,
            'keywords' => ['Cache::flexible', 'stale while revalidate', 'cache', 'freshness'],
        ],
        [
            'slug' => 'schedule-on-one-server-can-lock-chia-se',
            'title' => 'Chỉ để một scheduler chạy tác vụ trên nhiều node',
            'category' => 'console',
            'summary' => 'Ngăn mỗi máy trong cluster cùng khởi chạy một lịch chạy duy nhất.',
            'explanation' => '`onOneServer()` dùng lock của cache để một scheduler giành quyền chạy event ở thời điểm đó. Tất cả scheduler phải dùng cache store có lock dùng chung; local file cache trên từng máy không tạo coordination giữa node.',
            'pitfall' => 'Lock scheduler không đảm bảo exactly-once cho side effect; process vẫn có thể chết sau khi bắt đầu. Job cần idempotency, timeout và theo dõi lần chạy bị bỏ lỡ.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:aggregate')
    ->dailyAt('02:15')
    ->onOneServer();
PHP,
            'keywords' => ['scheduler', 'onOneServer', 'distributed lock', 'cron'],
        ],
        [
            'slug' => 'schedule-without-overlapping-khi-job-chua-xong',
            'title' => 'Chặn lịch chạy chồng lấn bằng withoutOverlapping',
            'category' => 'console',
            'summary' => 'Bỏ lượt chạy mới nếu lượt trước vẫn đang giữ lock của schedule event.',
            'explanation' => '`withoutOverlapping()` bảo vệ một command/event khỏi hai lần chạy đồng thời khi thời gian xử lý dài hơn chu kỳ lịch. Có thể truyền thời hạn lock theo phút; chọn giá trị lớn hơn thời gian job tối đa dự kiến nhưng có giới hạn để lock không kẹt vô hạn.',
            'pitfall' => 'Lock hết hạn khi process cũ vẫn chạy có thể cho phép overlap. Dùng cùng cache store giữa scheduler, đặt timeout cho command và giám sát thời lượng thật.',
            'code' => <<<'PHP'
Schedule::command('imports:sync')
    ->everyFiveMinutes()
    ->withoutOverlapping(30);
PHP,
            'keywords' => ['withoutOverlapping', 'scheduler', 'lock', 'concurrency'],
        ],
        [
            'slug' => 'bind-config-primitive-theo-consumer',
            'title' => 'Bind primitive từ config tại composition root',
            'category' => 'container',
            'summary' => 'Cấp endpoint/cấu hình cho đúng consumer thay vì đọc config rải rác trong nghiệp vụ.',
            'explanation' => 'Container tự resolve class dependency, nhưng string/int cần giá trị cụ thể. Contextual binding gắn primitive vào consumer cần nó, giúp constructor thể hiện contract và test có thể thay dependency mà không sửa global config.',
            'pitfall' => 'Không bind secret thành giá trị mặc định trong source. Lấy secret từ cấu hình được inject bởi môi trường và tránh expose trong exception hoặc debug output.',
            'code' => <<<'PHP'
$this->app->when(PartnerClient::class)
    ->needs('$baseUrl')
    ->giveConfig('services.partner.base_url');

final class PartnerClient
{
    public function __construct(private string $baseUrl) {}
}
PHP,
            'keywords' => ['service container', 'giveConfig', 'contextual binding', 'dependency injection'],
        ],
        [
            'slug' => 'contextual-binding-implementation-theo-consumer',
            'title' => 'Chọn implementation theo consumer',
            'category' => 'container',
            'summary' => 'Cho hai service dùng cùng interface nhưng nhận implementation phù hợp từng nhiệm vụ.',
            'explanation' => 'Contextual binding hữu ích khi một interface có nhiều implementation hợp lệ và từng consumer cần một lựa chọn khác. Quy tắc nằm ở composition root; consumer vẫn phụ thuộc abstraction thay vì tự kiểm tra environment hoặc tự khởi tạo adapter.',
            'pitfall' => 'Nếu danh sách implementation tăng nhiều, cân nhắc đặt tên abstraction theo capability thay vì thêm nhiều contextual rule khó tra cứu.',
            'code' => <<<'PHP'
$this->app->when(InvoiceExporter::class)
    ->needs(ArtifactStorage::class)
    ->give(S3ArtifactStorage::class);

$this->app->when(PreviewExporter::class)
    ->needs(ArtifactStorage::class)
    ->give(LocalArtifactStorage::class);
PHP,
            'keywords' => ['contextual binding', 'service container', 'interface', 'composition root'],
        ],
        [
            'slug' => 'withwherehas-loc-va-load-cung-mot-tap-quan-he',
            'title' => 'Dùng withWhereHas để lọc và eager load cùng điều kiện',
            'category' => 'eloquent',
            'summary' => 'Giữ tập quan hệ đã tải khớp với điều kiện dùng để lọc model cha.',
            'explanation' => 'Khi cần các project có task mở và chỉ muốn tải task mở, hai closure riêng có thể vô tình lệch điều kiện. `withWhereHas` áp cùng callback vào existence filter và eager load.',
            'pitfall' => 'Nếu cần bộ điều kiện khác nhau cho lọc cha và dữ liệu hiển thị, dùng `whereHas` cùng `with` riêng để biểu đạt khác biệt rõ ràng.',
            'code' => <<<'PHP'
$projects = Project::query()
    ->withWhereHas('tasks', fn ($query) => $query->where('status', 'open'))
    ->get();
PHP,
            'keywords' => ['withWhereHas', 'whereHas', 'eager loading', 'relationship'],
        ],
        [
            'slug' => 'wherebelongsto-loc-theo-parent-model',
            'title' => 'Dùng whereBelongsTo để lọc theo model cha',
            'category' => 'eloquent',
            'summary' => 'Tránh tự viết foreign-key khi lọc theo một model đã có.',
            'explanation' => '`whereBelongsTo($user)` suy ra quan hệ belongs-to phù hợp và tạo điều kiện theo khóa ngoại. Khi model có nhiều quan hệ cùng trỏ tới một class, truyền tên relationship để tránh mơ hồ.',
            'pitfall' => 'Đây là cú pháp query tiện lợi, không thay authorization. Model cha vẫn phải được resolve trong phạm vi caller được phép truy cập.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->whereBelongsTo($user, 'author')
    ->latest()
    ->get();
PHP,
            'keywords' => ['whereBelongsTo', 'belongsTo', 'foreign key', 'Eloquent'],
        ],
        [
            'slug' => 'withexists-khi-chi-can-biet-quan-he-ton-tai',
            'title' => 'Dùng withExists khi chỉ cần cờ quan hệ tồn tại',
            'category' => 'eloquent',
            'summary' => 'Lấy boolean aggregate thay vì hydrate collection hoặc đếm toàn bộ quan hệ.',
            'explanation' => 'Badge “có bình luận mới” thường chỉ cần true/false. `withExists` tạo thuộc tính `comments_exists` mà không tải mọi comment hay tính count chính xác.',
            'pitfall' => 'Không suy diễn count từ boolean; nếu UI cần số lượng thì dùng `withCount`. Kiểm tra query plan và index khóa ngoại khi bảng quan hệ lớn.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->withExists(['comments as has_approved_comments' => fn ($query) =>
        $query->where('is_approved', true)
    ])
    ->get();
PHP,
            'keywords' => ['withExists', 'exists', 'relationship', 'aggregate'],
        ],
        [
            'slug' => 'loc-khoang-thoi-gian-de-giu-index-ngay-tao',
            'title' => 'Lọc khoảng thời gian thay vì bọc cột ngày trong hàm',
            'category' => 'eloquent',
            'summary' => 'Viết điều kiện năm thành khoảng nửa mở để database tận dụng index trên timestamp.',
            'explanation' => '`whereYear(created_at, $year)` thường biến cột thành biểu thức trong SQL và có thể làm index B-tree thông thường kém hiệu quả. Khoảng `[đầu năm, đầu năm sau)` giữ cột nguyên trạng và tránh lỗi ở phần microsecond cuối năm.',
            'pitfall' => 'Tính mốc theo timezone nghiệp vụ thống nhất với cách dữ liệu được lưu; đừng dùng `23:59:59` làm ranh giới cuối.',
            'code' => <<<'PHP'
$start = Carbon\CarbonImmutable::create($year, 1, 1, 0, 0, 0, $timezone);
$end = $start->addYear();

$orders = Order::query()
    ->where('created_at', '>=', $start)
    ->where('created_at', '<', $end)
    ->get();
PHP,
            'keywords' => ['whereYear', 'date range', 'index', 'query plan', 'timezone'],
        ],
        [
            'slug' => 'so-sanh-model-bang-is-thay-vi-so-sanh-id',
            'title' => 'So sánh model bằng is khi cần đồng nhất record',
            'category' => 'eloquent',
            'summary' => 'So sánh model theo loại và khóa thay vì so sánh object identity.',
            'explanation' => '`is()` trả lời hai instance Eloquent có đại diện cùng record hay không. Điều này hữu ích khi một model được query lại và cần so với model đang giữ trong memory.',
            'pitfall' => 'Cùng record không có nghĩa dữ liệu trong hai object mới nhất như nhau; kiểm tra `isDirty`/refresh riêng khi trạng thái thuộc tính quan trọng.',
            'code' => <<<'PHP'
$first = User::findOrFail($userId);
$second = User::findOrFail($userId);

$sameRecord = $first->is($second); // true
PHP,
            'keywords' => ['Model::is', 'model identity', 'Eloquent'],
        ],
        [
            'slug' => 'doc-gia-tri-goc-khi-model-co-cast',
            'title' => 'Đọc raw attribute khi cast che giá trị lưu trữ',
            'category' => 'eloquent',
            'summary' => 'Phân biệt giá trị đã cast với giá trị gốc lấy từ database.',
            'explanation' => 'Accessor/cast có thể biến đổi thuộc tính khi đọc. `getRawOriginal()` hữu ích khi cần so sánh hoặc chẩn đoán chính xác giá trị đã hydrate, còn `getOriginal()` phản ánh semantics của model và cast tùy phiên bản/cấu hình.',
            'pitfall' => 'Không dùng raw value để bỏ qua validation/authorization hoặc gửi dữ liệu nội bộ ra API. Chỉ dùng khi nghiệp vụ thật sự cần representation lưu trữ.',
            'code' => <<<'PHP'
$user = User::findOrFail($userId);

$displayValue = $user->username;
$storedValue = $user->getRawOriginal('username');
PHP,
            'keywords' => ['getRawOriginal', 'cast', 'accessor', 'Eloquent'],
        ],
        [
            'slug' => 'factory-state-de-dat-ten-cho-fixture',
            'title' => 'Đặt tên factory state cho fixture theo nghiệp vụ',
            'category' => 'factories',
            'summary' => 'Thay các mảng thuộc tính lặp bằng trạng thái có tên thể hiện bối cảnh test.',
            'explanation' => 'Factory state gom tập thuộc tính thường đi cùng nhau, như tài khoản đã xác minh hoặc đơn hàng đã thanh toán. Test đọc được trạng thái nghiệp vụ mà không phải nhớ giá trị enum/field nội bộ.',
            'pitfall' => 'Không để state ẩn side effect hoặc tạo quan hệ không liên quan. Mỗi state nên giữ tên và thay đổi nhỏ, có thể kết hợp dự đoán được.',
            'code' => <<<'PHP'
// Trong UserFactory:
public function verified(): static
{
    return $this->state(fn () => ['email_verified_at' => now()]);
}

User::factory()->verified()->create();
PHP,
            'keywords' => ['factory state', 'fixtures', 'testing', 'test data'],
        ],
        [
            'slug' => 'factory-tao-quan-he-theo-y-dinh-test',
            'title' => 'Tạo quan hệ qua factory thay vì gắn ID thủ công',
            'category' => 'factories',
            'summary' => 'Dùng factory relationship để fixture thể hiện cấu trúc dữ liệu cần cho test.',
            'explanation' => '`for()` tạo parent và gắn foreign key; `has()` tạo các child liên quan. Cách này tránh phụ thuộc ID cố định và làm fixture gần với mô hình domain hơn.',
            'pitfall' => 'Tạo tối thiểu quan hệ cần thiết; factory graph lớn làm test chậm và có thể che query thừa. Dùng model đã có khi nhiều record cần cùng parent.',
            'code' => <<<'PHP'
$post = Post::factory()
    ->for(User::factory(), 'author')
    ->has(Comment::factory()->count(2))
    ->create();
PHP,
            'keywords' => ['factory', 'for', 'has', 'relationships', 'fixtures'],
        ],
        [
            'slug' => 'tao-temporary-url-cho-file-private',
            'title' => 'Tạo URL có thời hạn cho file private',
            'category' => 'filesystem',
            'summary' => 'Cấp quyền tải file tạm thời mà không mở public toàn bộ bucket.',
            'explanation' => 'Với disk hỗ trợ temporary URL, backend ký URL hết hạn sau một khoảng ngắn. Ứng dụng có thể trả link tải mà không proxy toàn bộ file qua PHP, trong khi object vẫn private.',
            'pitfall' => 'URL ký là bearer capability: ai có URL đều có thể dùng đến khi hết hạn. Không log hoặc gửi qua channel không tin cậy; xác thực và authorization trước khi tạo URL, đồng thời giới hạn thời hạn.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Storage;

$downloadUrl = Storage::disk('s3')
    ->temporaryUrl($path, now()->addMinutes(5));
PHP,
            'keywords' => ['temporaryUrl', 'private files', 'S3', 'filesystem', 'presigned URL'],
        ],
        [
            'slug' => 'dung-blank-filled-theo-semantics-input',
            'title' => 'Chọn blank hoặc filled theo nghĩa dữ liệu',
            'category' => 'helpers',
            'summary' => 'Kiểm tra giá trị rỗng của input mà không nhầm chuỗi 0 với dữ liệu vắng mặt.',
            'explanation' => '`blank()` và `filled()` xử lý nhất quán null, chuỗi rỗng và collection rỗng hơn các điều kiện truthy thông thường. Chúng hữu ích khi form phân biệt field bỏ trống với field có giá trị hợp lệ như `"0"`.',
            'pitfall' => '`blank(false)` được xem là blank; nếu boolean false là giá trị hợp lệ trong contract, kiểm tra `has()`/kiểu dữ liệu thay vì dùng helper chung.',
            'code' => <<<'PHP'
if (filled($request->input('quantity'))) {
    $quantity = (int) $request->input('quantity');
}

if (blank($filters)) {
    // Dùng bộ lọc mặc định.
}
PHP,
            'keywords' => ['blank', 'filled', 'input', 'null', 'empty string'],
        ],
        [
            'slug' => 'data-get-doc-du-lieu-long-voi-default',
            'title' => 'Dùng data_get cho cấu trúc lồng nhau tùy chọn',
            'category' => 'helpers',
            'summary' => 'Đọc nested array/object mà không viết chuỗi kiểm tra isset lặp lại.',
            'explanation' => '`data_get` hỗ trợ dot path và giá trị mặc định khi một nhánh không tồn tại. Nó phù hợp cho payload bên ngoài có cấu trúc lồng nhau; sau khi đọc, vẫn validate kiểu và domain trước khi dùng.',
            'pitfall' => 'Default chỉ xử lý thiếu path, không xác nhận dữ liệu đúng kiểu hay đáng tin. Đừng dùng helper này thay schema validation ở ranh giới webhook/API.',
            'code' => <<<'PHP'
$currency = data_get($payload, 'invoice.money.currency', 'VND');
$lineItems = data_get($payload, 'invoice.items', []);
PHP,
            'keywords' => ['data_get', 'nested array', 'payload', 'default'],
        ],
        [
            'slug' => 'dung-rescue-chi-cho-loi-co-fallback',
            'title' => 'Dùng rescue khi có fallback hợp lệ cho exception',
            'category' => 'helpers',
            'summary' => 'Bắt exception có chủ đích và trả fallback, đồng thời vẫn có thể ghi nhận lỗi.',
            'explanation' => '`rescue` phù hợp với thao tác phụ như lấy gợi ý cache khi giá trị mặc định vẫn đủ dùng. Hàm mặc định report exception; có thể truyền fallback tường minh và tùy chọn report theo contract.',
            'pitfall' => 'Không bọc logic chính hoặc thao tác ghi tiền trong `rescue` rồi tiếp tục như thành công; điều đó biến lỗi thật thành dữ liệu giả và gây mất dấu incident.',
            'code' => <<<'PHP'
$recommendations = rescue(
    fn () => $recommendationService->for($user),
    rescue: [],
    report: true,
);
PHP,
            'keywords' => ['rescue', 'exception', 'fallback', 'report'],
        ],
        [
            'slug' => 'gui-notification-den-recipient-khong-co-model',
            'title' => 'Gửi notification cho recipient không cần User model',
            'category' => 'mail',
            'summary' => 'Dùng Notification::route cho email/SMS một lần thay vì tạo bản ghi giả.',
            'explanation' => 'On-demand routing hữu ích cho địa chỉ nhận được từ một quy trình đã xác minh nhưng không gắn với account trong database. Notification vẫn dùng channel và queue policy chung.',
            'pitfall' => 'Recipient phải được kiểm tra quyền nhận và chuẩn hóa theo nghiệp vụ. Không cho caller chỉ định tùy ý địa chỉ nhận khi notification chứa dữ liệu riêng tư.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Notification;

Notification::route('mail', $verifiedEmail)
    ->notify(new InvoiceReady($invoiceId));
PHP,
            'keywords' => ['Notification::route', 'on-demand notification', 'mail', 'recipient'],
        ],
        [
            'slug' => 'foreignidfor-tu-model-de-giam-lech-kieu-khoa',
            'title' => 'Dùng foreignIdFor để khớp kiểu khóa của model',
            'category' => 'migrations',
            'summary' => 'Tạo foreign key column theo key type của model thay vì giả định mọi khóa đều là bigint.',
            'explanation' => '`foreignIdFor(User::class)` suy ra tên cột và loại khóa phù hợp với model, hữu ích khi ứng dụng có model dùng UUID/ULID lẫn integer key. Ràng buộc `constrained()` làm quan hệ được thực thi ở database.',
            'pitfall' => 'Tên bảng và khóa ngoại cần khớp quy ước hoặc được truyền rõ. Đánh giá hành vi delete/update trước khi thêm cascade vào bảng có dữ liệu nghiệp vụ.',
            'code' => <<<'PHP'
Schema::create('api_tokens', function (Blueprint $table): void {
    $table->id();
    $table->foreignIdFor(User::class)->constrained();
    $table->string('name');
    $table->timestamps();
});
PHP,
            'keywords' => ['foreignIdFor', 'foreign key', 'UUID', 'ULID', 'migration'],
        ],
        [
            'slug' => 'tao-index-composite-theo-thu-tu-filter-va-sort',
            'title' => 'Thiết kế composite index theo query thực tế',
            'category' => 'migrations',
            'summary' => 'Sắp thứ tự cột index theo điều kiện lọc và sort thường dùng, rồi xác nhận bằng query plan.',
            'explanation' => 'Composite B-tree index thường phát huy tốt từ leftmost prefix. Nếu query luôn lọc theo tenant rồi sắp theo thời gian/ID, index có thể đi theo chính thứ tự đó. Quyết định phải dựa trên query frequency, cardinality và kế hoạch thực thi thật.',
            'pitfall' => 'Index làm tăng dung lượng và chi phí ghi; thêm index chỉ vì thấy cột xuất hiện trong WHERE có thể làm write chậm mà không cải thiện plan. DDL online/lock phụ thuộc database engine và phiên bản.',
            'code' => <<<'PHP'
Schema::table('events', function (Blueprint $table): void {
    $table->index(['tenant_id', 'created_at', 'id'], 'events_tenant_created_id_idx');
});

// Sau khi migrate, kiểm EXPLAIN bằng query đại diện trên engine production.
PHP,
            'keywords' => ['composite index', 'leftmost prefix', 'EXPLAIN', 'query plan'],
        ],
        [
            'slug' => 'tao-temporary-signed-route-co-expiry',
            'title' => 'Tạo signed route có thời hạn cho link chia sẻ',
            'category' => 'routing',
            'summary' => 'Phát hành URL có chữ ký và expiry để xác minh link không bị sửa.',
            'explanation' => '`temporarySignedRoute` ký URL kèm thời hạn; middleware `signed` từ chối URL bị thay query/path hoặc đã hết hạn. Dùng cho xác minh email hoặc download link có thời hạn.',
            'pitfall' => 'URL ký là bearer token, không thay authorization nếu tài nguyên yêu cầu user/tenant identity. Giữ expiry ngắn, không log query nhạy cảm và cân nhắc revoke khi cần thu hồi trước hạn.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\URL;

$url = URL::temporarySignedRoute(
    'documents.download',
    now()->addMinutes(10),
    ['document' => $document->getRouteKey()],
);

Route::get('/documents/{document}/download', DownloadDocumentController::class)
    ->name('documents.download')
    ->middleware('signed');
PHP,
            'keywords' => ['signed route', 'temporarySignedRoute', 'URL signature', 'expiry'],
        ],
        [
            'slug' => 'to-route-de-redirect-bang-route-name',
            'title' => 'Redirect theo route name bằng to_route',
            'category' => 'routing',
            'summary' => 'Giữ redirect ổn định khi path thay đổi bằng cách tham chiếu route name.',
            'explanation' => '`to_route` tạo redirect response từ named route và route parameters, giúp controller không lặp URL path. Route name nên là một phần của contract nội bộ giữa controller, view và test.',
            'pitfall' => 'Nếu redirect sau POST, xác định rõ status/PRG behavior và chỉ truyền parameters đã được authorize; không đưa URL do client cung cấp vào redirect tùy ý.',
            'code' => <<<'PHP'
return to_route('orders.show', ['order' => $order])
    ->with('status', 'Đã cập nhật đơn hàng.');
PHP,
            'keywords' => ['to_route', 'named route', 'redirect', 'PRG'],
        ],
        [
            'slug' => 'kiem-tra-header-request-bang-hasheader',
            'title' => 'Dùng hasHeader thay vì tự parse request header',
            'category' => 'routing',
            'summary' => 'Kiểm tra header không phân biệt hoa thường theo semantics HTTP.',
            'explanation' => '`hasHeader` trả lời request có header đó hay không, tránh kiểm tra trực tiếp mảng header với casing không ổn định. Nếu cần so sánh giá trị cụ thể, truyền value và vẫn validate nguồn dữ liệu.',
            'pitfall' => 'Header như `X-Forwarded-For` chỉ đáng tin khi được reverse proxy tin cậy ghi lại và cấu hình trusted proxy đúng; sự hiện diện của header không xác thực nguồn gửi.',
            'code' => <<<'PHP'
if ($request->hasHeader('X-Request-Source')) {
    $source = $request->header('X-Request-Source');
}
PHP,
            'keywords' => ['hasHeader', 'HTTP header', 'request', 'trusted proxy'],
        ],
        [
            'slug' => 'chan-http-request-that-trong-feature-test',
            'title' => 'Chặn HTTP request thật trong test',
            'category' => 'testing',
            'summary' => 'Fail test ngay khi code gọi mạng mà chưa được fake hoặc mock.',
            'explanation' => '`preventStrayRequests()` giúp test không âm thầm phụ thuộc mạng ngoài hoặc gửi request thật. Fake các endpoint cần dùng với response cố định để test có thể lặp lại và kiểm tra contract.',
            'pitfall' => 'Chỉ bật trong test environment; thêm fake cho mọi outbound request mong đợi và kiểm số lần gọi, URL, payload khi chúng là một phần của contract.',
            'code' => <<<'PHP'
protected function setUp(): void
{
    parent::setUp();

    Http::preventStrayRequests();
    Http::fake([
        'https://billing.example.test/*' => Http::response(['status' => 'ok'], 200),
    ]);
}
PHP,
            'keywords' => ['Http::preventStrayRequests', 'Http::fake', 'testing', 'network'],
        ],
        [
            'slug' => 'travelto-de-test-thoi-gian-ma-khong-phu-thuoc-clock',
            'title' => 'Đóng băng thời gian trong test',
            'category' => 'testing',
            'summary' => 'Kiểm tra expiry, lịch chạy và ngày tháng mà không phụ thuộc đồng hồ thật.',
            'explanation' => 'Time travel của Laravel làm cho logic dựa trên `now()` có thể dự đoán trong test. Đặt thời điểm cụ thể trước khi chạy action để kiểm các ranh giới như hết hạn đúng tại deadline.',
            'pitfall' => 'Test cả ngay trước, đúng thời điểm và ngay sau boundary; không dùng sleep để đợi thời gian trôi vì vừa chậm vừa flaky.',
            'code' => <<<'PHP'
public function test_invitation_expires_at_its_deadline(): void
{
    $deadline = now()->addMinutes(30);
    $invitation = Invitation::factory()->create(['expires_at' => $deadline]);

    $this->travelTo($deadline);

    $this->get(route('invitations.show', $invitation))
        ->assertGone();
}
PHP,
            'keywords' => ['travelTo', 'time travel', 'expiry', 'testing', 'clock'],
        ],
        [
            'slug' => 'assertmodelmissing-cho-model-instance',
            'title' => 'Dùng assertModelMissing để kiểm tra model đã bị xóa',
            'category' => 'testing',
            'summary' => 'Assert theo model key thay vì tự viết điều kiện database missing.',
            'explanation' => '`assertModelMissing($model)` làm ý định test rõ ràng khi endpoint xóa record. Có thể kết hợp kiểm response và authorization để chứng minh request đúng caller đã xóa đúng model.',
            'pitfall' => 'Với soft delete, model vẫn còn trong bảng; chọn assertion theo semantics cần kiểm, chẳng hạn trashed state thay vì missing vật lý.',
            'code' => <<<'PHP'
$response = $this->actingAs($owner)
    ->delete(route('posts.destroy', $post));

$response->assertNoContent();
$this->assertModelMissing($post);
PHP,
            'keywords' => ['assertModelMissing', 'soft delete', 'database test', 'deletion'],
        ],
        [
            'slug' => 'bail-dung-kiem-tra-tiep-tren-cung-field',
            'title' => 'Dùng bail để dừng validation rule trên field lỗi',
            'category' => 'validation',
            'summary' => 'Tránh chạy rule tốn kém sau khi một field đã sai định dạng cơ bản.',
            'explanation' => 'Rule `bail` dừng các rule tiếp theo trên cùng attribute sau lỗi đầu tiên. Đặt trước rule có thể gọi database hoặc rule custom để không thực hiện công việc vô ích với input sai shape.',
            'pitfall' => '`bail` chỉ dừng trên field đó, không dừng toàn bộ request; dùng cấu hình stop-on-first-failure riêng nếu thật sự muốn behavior toàn request.',
            'code' => <<<'PHP'
'email' => [
    'bail',
    'required',
    'email:rfc',
    Rule::unique('users', 'email'),
],
PHP,
            'keywords' => ['bail', 'validation', 'Rule::unique', 'Form Request'],
        ],
        [
            'slug' => 'gioi-han-key-cho-nested-array-validation',
            'title' => 'Allowlist key của nested array khi validate',
            'category' => 'validation',
            'summary' => 'Ngăn field lạ đi qua validation chỉ vì các field con đã có rule.',
            'explanation' => 'Rule `array:key1,key2` giới hạn keys hợp lệ của object/array. Sau validation, lấy `validated()` để tránh các trường tùy ý từ client trôi vào mass assignment hoặc command.',
            'pitfall' => 'Khai báo đầy đủ field hợp lệ ở mỗi cấp; test thêm key nhạy cảm không mong đợi như `role`, `price` hoặc `tenant_id`.',
            'code' => <<<'PHP'
'items' => ['required', 'array'],
'items.*' => ['required', 'array:sku,quantity'],
'items.*.sku' => ['required', 'string', 'max:64'],
'items.*.quantity' => ['required', 'integer', 'min:1'],
PHP,
            'keywords' => ['array validation', 'allowlist', 'validated input', 'mass assignment'],
        ],
        [
            'slug' => 'normalize-input-trong-prepareforvalidation',
            'title' => 'Chuẩn hóa input trước khi chạy validation rules',
            'category' => 'validation',
            'summary' => 'Đưa biến thể định dạng có thể chuẩn hóa về dạng chuẩn ở Form Request boundary.',
            'explanation' => '`prepareForValidation()` phù hợp cho phép chuẩn hóa an toàn như trim/lowercase email trước khi áp rule. Business validation vẫn diễn ra sau đó; đừng tự sửa dữ liệu sai kiểu hoặc bỏ qua lỗi chỉ để rule pass.',
            'pitfall' => 'Chỉ biến đổi khi input là kiểu dự kiến. Không cast array thành string hoặc chuẩn hóa số điện thoại theo locale mà không có quy tắc domain rõ.',
            'code' => <<<'PHP'
protected function prepareForValidation(): void
{
    $email = $this->input('email');

    if (is_string($email)) {
        $this->merge(['email' => mb_strtolower(trim($email))]);
    }
}
PHP,
            'keywords' => ['prepareForValidation', 'Form Request', 'normalization', 'validation'],
        ],
        [
            'slug' => 'blade-class-directive-cho-class-co-dieu-kien',
            'language' => 'blade',
            'title' => 'Dùng @class để ghép class theo trạng thái',
            'category' => 'views',
            'summary' => 'Tránh nối chuỗi class thủ công trong Blade.',
            'explanation' => '`@class` nhận mảng class và biểu thức boolean, giúp class điều kiện tách khỏi chuỗi HTML dài. Các class cơ sở vẫn luôn được giữ, còn key có giá trị true sẽ được thêm vào output.',
            'pitfall' => 'Giữ class tĩnh dễ tìm để Tailwind có thể scan ở build time; đừng tạo tên class utility bằng nối chuỗi runtime.',
            'code' => <<<'PHP'
<a @class([
    'rounded-lg px-4 py-2',
    'bg-primary-600 text-white' => $active,
    'text-zinc-600 hover:bg-zinc-100' => ! $active,
]) href="{{ $href }}">
    {{ $slot }}
</a>
PHP,
            'keywords' => ['Blade @class', 'conditional classes', 'Tailwind', 'views'],
        ],
        [
            'slug' => 'dung-loop-parent-trong-vong-lap-blade-long-nhau',
            'language' => 'blade',
            'title' => 'Dùng loop parent trong vòng lặp Blade lồng nhau',
            'category' => 'views',
            'summary' => 'Truy cập vị trí của vòng lặp cha mà không tự quản lý biến đếm.',
            'explanation' => 'Biến `$loop` cung cấp metadata của vòng lặp hiện tại; `$loop->parent` truy cập loop ngoài. Điều này hữu ích khi render danh sách nhóm và item có số thứ tự hoặc class phụ thuộc vị trí.',
            'pitfall' => 'Đừng đặt business logic nặng vào template. Nếu dữ liệu cần nhóm/sắp xếp phức tạp, chuẩn bị view model trước khi render.',
            'code' => <<<'PHP'
@foreach ($groups as $group)
    @foreach ($group->items as $item)
        <span>{{ $loop->parent->iteration }}.{{ $loop->iteration }}</span>
    @endforeach
@endforeach
PHP,
            'keywords' => ['$loop', 'Blade', 'nested loop', 'views'],
        ],
        [
            'slug' => 'aware-truyen-context-cho-nested-blade-component',
            'language' => 'blade',
            'title' => 'Dùng @aware cho context của nested Blade component',
            'category' => 'views',
            'summary' => 'Cho component con đọc một prop đã được component cha công bố.',
            'explanation' => '`@aware` giúp component item nhận context như màu hoặc kích thước từ parent component khi render qua slot. Parent phải truyền prop đó; đây không phải global state tự động.',
            'pitfall' => 'Nếu prop là contract bắt buộc hoặc component con được dùng độc lập, khai báo prop trực tiếp rõ ràng thay vì dựa hoàn toàn vào context ẩn.',
            'code' => <<<'PHP'
{{-- components/menu.blade.php --}}
@props(['activeColor' => 'primary'])
<nav {{ $attributes }}>{{ $slot }}</nav>

{{-- menu usage --}}
<x-menu active-color="indigo">
    <x-menu.item :active="$isActive">Dashboard</x-menu.item>
</x-menu>

{{-- components/menu/item.blade.php --}}
@props(['active' => false])
@aware(['activeColor' => 'primary'])
@php
    $activeColorClass = [
        'primary' => 'text-primary-700',
        'indigo' => 'text-indigo-700',
    ][$activeColor] ?? 'text-zinc-700';
@endphp
<a @class([
    'text-zinc-700' => ! $active,
    $activeColorClass => $active,
])>{{ $slot }}</a>
PHP,
            'keywords' => ['Blade @aware', 'nested component', 'slots', 'context', 'Tailwind static class'],
        ],
        [
            'slug' => 'queue-ratelimit-theo-tenant-hoac-provider',
            'title' => 'Rate limit job theo tenant hoặc dịch vụ ngoài',
            'category' => 'queue',
            'summary' => 'Giới hạn tốc độ worker gọi API đối tác mà không chặn toàn bộ queue.',
            'explanation' => 'Queue middleware `RateLimited` dùng named limiter để release job khi quota chưa cho phép. Key theo tenant/provider giúp một khách hàng vượt quota không làm nghẽn công việc của nhóm khác.',
            'pitfall' => 'Release làm tăng attempt count tùy queue/config; phối hợp `tries`, backoff và retry window để job không thất bại chỉ vì quota kéo dài. Limiter store phải dùng được xuyên worker.',
            'code' => <<<'PHP'
RateLimiter::for('partner-api', fn (SyncPartner $job) =>
    Limit::perMinute(30)->by('partner:'.$job->partnerId)
);

public function middleware(): array
{
    return [new RateLimited('partner-api')];
}
PHP,
            'keywords' => ['RateLimited', 'queue middleware', 'rate limit', 'tenant'],
        ],
        [
            'slug' => 'xoa-job-neu-model-da-bi-xoa',
            'title' => 'Discard job nếu model đã bị xóa trong lúc chờ',
            'category' => 'queue',
            'summary' => 'Chọn behavior rõ ràng cho job stale khi model không còn tồn tại.',
            'explanation' => 'Job serialize Eloquent model theo identifier và có thể gặp `ModelNotFoundException` nếu record bị xóa trước khi worker chạy. `deleteWhenMissingModels` phù hợp khi job lúc đó không còn ý nghĩa và có thể bỏ an toàn.',
            'pitfall' => 'Không bật nếu cần audit, cleanup hoặc đối soát khi model biến mất. Với soft delete, quan hệ giữa model missing và trashed cần được xác định theo nghiệp vụ.',
            'code' => <<<'PHP'
class RebuildUserSearchIndex implements ShouldQueue
{
    public bool $deleteWhenMissingModels = true;

    public function __construct(public User $user) {}
}
PHP,
            'keywords' => ['deleteWhenMissingModels', 'queue', 'stale job', 'ModelNotFoundException'],
        ],
        [
            'slug' => 'ghi-nhan-exception-expected-ma-khong-tao-alert',
            'title' => 'Phân loại exception dự kiến trước khi bỏ báo cáo',
            'category' => 'errors',
            'summary' => 'Giảm noise từ lỗi nghiệp vụ đã biết mà không che lỗi hệ thống ngoài dự kiến.',
            'explanation' => 'Exception handler cho phép loại một class lỗi dự kiến khỏi error reporting tập trung. Chỉ làm vậy khi caller vẫn nhận status/response đúng và có metric hoặc log phù hợp nếu tần suất lỗi cần theo dõi.',
            'pitfall' => 'Không suppress `Throwable` rộng hoặc lỗi database tổng quát; điều đó làm mất tín hiệu incident. Giữ nguyên rendering/error response và chỉ loại chính xác exception có chủ đích.',
            'code' => <<<'PHP'
use App\Exceptions\CouponExpired;
use Illuminate\Foundation\Configuration\Exceptions;

->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->dontReport([CouponExpired::class]);
})
PHP,
            'keywords' => ['exception reporting', 'dontReport', 'noise', 'Laravel bootstrap'],
        ],
        [
            'slug' => 'sole-khi-can-dung-mot-ket-qua-chinh-xac',
            'title' => 'Dùng sole khi contract yêu cầu đúng một kết quả',
            'category' => 'collections',
            'summary' => 'Báo lỗi khi tập kết quả rỗng hoặc có nhiều hơn một phần tử.',
            'explanation' => '`sole()` diễn đạt invariant “chính xác một” trực tiếp. Nếu không có hoặc có nhiều kết quả, nó ném exception thay vì âm thầm lấy phần tử đầu như `first()`.',
            'pitfall' => 'Nếu uniqueness là invariant persistence, vẫn cần unique constraint ở database. `sole()` chỉ kiểm tra kết quả của query tại thời điểm đọc.',
            'code' => <<<'PHP'
$account = Account::query()
    ->where('external_id', $externalId)
    ->get()
    ->sole();
PHP,
            'keywords' => ['Collection::sole', 'uniqueness', 'invariant', 'Eloquent'],
        ],
        [
            'slug' => 'tim-gia-tri-trung-lap-bang-duplicates',
            'title' => 'Tìm duplicate trong collection trước khi import',
            'category' => 'collections',
            'summary' => 'Phát hiện key trùng trong batch đã nạp vào memory trước khi ghi database.',
            'explanation' => '`duplicates()` trả các phần tử có value/key đã xuất hiện trước đó, tiện cho validation của file import vừa phải. Chuẩn hóa giá trị trước khi so sánh nếu email hoặc mã nghiệp vụ không phân biệt hoa thường.',
            'pitfall' => 'Collection cần chứa toàn bộ batch; với file lớn, kiểm trùng theo chunk hoặc dùng staging table/unique index. Chỉ check trong memory không ngăn race giữa nhiều request.',
            'code' => <<<'PHP'
$duplicateEmails = collect($rows)
    ->duplicates(fn (array $row) => mb_strtolower(trim($row['email'])));

if ($duplicateEmails->isNotEmpty()) {
    throw ValidationException::withMessages([
        'file' => 'File có email bị lặp.',
    ]);
}
PHP,
            'keywords' => ['duplicates', 'Collection', 'import', 'duplicate keys'],
        ],
        [
            'slug' => 'prunable-don-dep-model-theo-chinh-sach-luu-tru',
            'title' => 'Dùng Prunable để dọn dữ liệu hết hạn có kiểm soát',
            'category' => 'eloquent',
            'summary' => 'Đưa điều kiện lưu trữ và vòng đời xóa vào model, rồi chạy bằng scheduler.',
            'explanation' => 'Trait `Prunable` cho phép model khai báo query xác định bản ghi được phép xóa; lệnh `model:prune` xử lý theo batch để không phải tự viết vòng lặp tải toàn bộ dữ liệu. Đây là cách biến retention policy thành code có thể review và vận hành định kỳ.',
            'pitfall' => 'Pruning là thao tác phá hủy: kiểm tra query bằng `--pretend`, đặt retention theo yêu cầu pháp lý/nghiệp vụ và rà quan hệ phụ thuộc, audit, backup trước khi bật lịch production. `MassPrunable` bỏ qua hydrate model và các model events.',
            'code' => <<<'PHP'
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class AuditLog extends Model
{
    use Prunable;

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(18));
    }
}

// Kiểm tra tập bản ghi trước khi cấu hình chạy định kỳ:
// php artisan model:prune --model=App\\Models\\AuditLog --pretend
PHP,
            'keywords' => ['Prunable', 'retention', 'model:prune', 'data lifecycle'],
        ],
        [
            'slug' => 'canh-bao-tong-thoi-gian-query-trong-request',
            'title' => 'Theo dõi tổng thời gian truy vấn trong một request',
            'category' => 'database',
            'summary' => 'Phát hiện endpoint chậm do nhiều query vừa phải, dù không query nào vượt ngưỡng riêng lẻ.',
            'explanation' => '`whenQueryingForLongerThan` gọi handler khi tổng thời gian database trong vòng đời connection vượt ngưỡng. Đây là tín hiệu bổ sung cho slow-query log: hữu ích khi endpoint phát sinh nhiều truy vấn nhỏ hoặc lặp lại.',
            'pitfall' => 'Đừng ghi bindings thô vào log vì có thể chứa email, token hoặc dữ liệu cá nhân. Gắn thông tin request/route an toàn, sampling nếu lưu lượng lớn, và đặt ngưỡng dựa trên SLO thay vì coi con số ví dụ là chuẩn.',
            'code' => <<<'PHP'
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

DB::whenQueryingForLongerThan(500, function (
    Connection $connection,
    QueryExecuted $event,
): void {
    logger()->warning('Database time budget exceeded', [
        'connection' => $connection->getName(),
        'query_ms' => $event->time,
        'sql_fingerprint' => hash('sha256', $event->sql),
    ]);
});
PHP,
            'keywords' => ['whenQueryingForLongerThan', 'observability', 'slow request', 'database latency'],
        ],
        [
            'slug' => 'khoa-ban-ghi-tranh-lost-update',
            'title' => 'Dùng pessimistic lock cho cập nhật cạnh tranh',
            'category' => 'database',
            'summary' => 'Đọc và sửa bản ghi trong cùng transaction khi hai request có thể cập nhật đồng thời.',
            'explanation' => '`lockForUpdate()` yêu cầu database khóa các hàng được chọn đến khi transaction kết thúc. Nó phù hợp với invariant cần đọc trạng thái hiện tại rồi quyết định ghi, ví dụ trừ tồn kho; khóa phải bao trùm cả lần đọc lẫn cập nhật.',
            'pitfall' => 'Lock có thể gây chờ hoặc deadlock. Giữ transaction ngắn, khóa theo thứ tự nhất quán, có retry cho deadlock và kiểm tra semantics của database engine. Với số dư/tồn kho, cân nhắc atomic update có điều kiện nếu invariant cho phép.',
            'code' => <<<'PHP'
DB::transaction(function () use ($productId, $quantity): void {
    $product = Product::query()
        ->whereKey($productId)
        ->lockForUpdate()
        ->firstOrFail();

    if ($product->stock < $quantity) {
        throw new InsufficientStock();
    }

    $product->decrement('stock', $quantity);
}, attempts: 3);
PHP,
            'keywords' => ['lockForUpdate', 'pessimistic locking', 'lost update', 'transaction', 'deadlock'],
        ],
        [
            'slug' => 'bind-tham-so-khi-viet-raw-expression',
            'title' => 'Bind giá trị khi viết raw SQL expression',
            'category' => 'database',
            'summary' => 'Giữ dữ liệu đầu vào tách khỏi câu SQL khi cần biểu thức database tùy chỉnh.',
            'explanation' => 'Query Builder bind giá trị truyền qua placeholder, giúp database xử lý dữ liệu như parameter thay vì cú pháp SQL. Dùng raw expression chỉ ở phần biểu thức cố định; mọi giá trị đến từ request hoặc dữ liệu ngoài phải đi qua binding.',
            'pitfall' => 'Bindings không dùng để thay tên cột, toán tử hay keyword. Nếu cần sort động, map input sang allowlist tên cột đã định nghĩa; không nội suy trực tiếp identifier từ client.',
            'code' => <<<'PHP'
$minimum = 100;

$orders = Order::query()
    ->whereRaw('total_cents >= ?', [$minimum])
    ->orderByDesc('created_at')
    ->get();
PHP,
            'keywords' => ['raw SQL', 'bindings', 'SQL injection', 'Query Builder'],
        ],
        [
            'slug' => 'lay-mot-scalar-bang-value-thay-vi-hydrate-model',
            'title' => 'Dùng value khi chỉ cần một scalar từ database',
            'category' => 'database',
            'summary' => 'Tránh hydrate cả Eloquent model khi logic chỉ cần một cột của một hàng.',
            'explanation' => '`value()` tạo truy vấn lấy một cột và trả trực tiếp scalar. Với existence check, dùng `exists()`; với danh sách giá trị dùng `pluck()`. Chọn API theo dạng dữ liệu cần để giảm object allocation và làm rõ intent.',
            'pitfall' => 'Nếu có thể có nhiều hàng, xác định thứ tự hoặc điều kiện duy nhất trước khi lấy scalar. `value()` không thay validation về uniqueness ở schema.',
            'code' => <<<'PHP'
$latestPaymentStatus = Payment::query()
    ->where('order_id', $orderId)
    ->latest('created_at')
    ->value('status');
PHP,
            'keywords' => ['value', 'scalar query', 'Eloquent performance', 'hydration'],
        ],
        [
            'slug' => 'api-resource-chi-include-quan-he-da-load',
            'title' => 'Dùng whenLoaded để Resource không tự gây N+1',
            'category' => 'api',
            'summary' => 'Chỉ serialize quan hệ khi controller hoặc query chủ động eager load.',
            'explanation' => '`whenLoaded` kiểm tra trạng thái relation trước khi đưa nó vào response. Nhờ vậy API Resource không âm thầm kích hoạt lazy loading; endpoint quyết định quan hệ nào được tải và representation chỉ phản ánh dữ liệu đã có.',
            'pitfall' => 'Resource không thay authorization. Eager load relation chỉ sau khi kiểm tra quyền, và giữ schema response ổn định khi relation bị bỏ qua thay vì tự tải trong serializer.',
            'code' => <<<'PHP'
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => UserResource::make($this->whenLoaded('author')),
        ];
    }
}

return PostResource::collection(
    Post::query()->with('author:id,name')->paginate(20),
);
PHP,
            'keywords' => ['API Resource', 'whenLoaded', 'N+1', 'serialization'],
        ],
        [
            'slug' => 'gui-http-requests-dong-thoi-bang-pool',
            'title' => 'Gửi các HTTP request độc lập bằng pool',
            'category' => 'api',
            'summary' => 'Chạy song song nhiều request độc lập để giảm tổng thời gian chờ I/O.',
            'explanation' => '`Http::pool` phù hợp khi một response cần dữ liệu từ nhiều upstream không phụ thuộc nhau. Đặt tên response để ghép kết quả dễ đọc; giới hạn concurrency theo capacity của upstream và timeout của toàn request.',
            'pitfall' => 'Pool không biến các thao tác thành transaction và thứ tự hoàn tất không đảm bảo. Kiểm tra từng response status, retry có giới hạn theo semantics idempotent và xử lý partial failure thay vì giả định tất cả upstream đều thành công.',
            'code' => <<<'PHP'
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

$responses = Http::pool(fn (Pool $pool) => [
    $pool->as('profile')->timeout(3)->get($profileUrl),
    $pool->as('balance')->timeout(3)->get($balanceUrl),
], concurrency: 2);

$profile = $responses['profile']->throw()->json();
$balance = $responses['balance']->throw()->json();
PHP,
            'keywords' => ['Http::pool', 'concurrency', 'upstream', 'partial failure'],
        ],
        [
            'slug' => 'tuy-chinh-hanh-vi-khi-route-binding-khong-tim-thay',
            'title' => 'Dùng missing callback cho route model binding',
            'category' => 'routing',
            'summary' => 'Chuyển hướng hoặc trả response nhất quán khi implicit binding không tìm thấy model.',
            'explanation' => 'Route `missing` xử lý trường hợp model binding thất bại ngay tại route boundary. Nó hữu ích cho URL public có chiến lược redirect hoặc response riêng; lỗi không bị trộn vào controller action vốn chỉ nhận model đã tồn tại.',
            'pitfall' => 'Không dùng redirect để che tài nguyên bị từ chối quyền truy cập. Authorization phải diễn ra sau binding và trước khi lộ dữ liệu; với API thường nên trả status 404/410 có contract rõ ràng.',
            'code' => <<<'PHP'
Route::get('/posts/{post:slug}', [PostController::class, 'show'])
    ->name('posts.show')
    ->missing(function (Request $request) {
        return to_route('posts.index')
            ->with('status', 'Bài viết không còn khả dụng.');
    });
PHP,
            'keywords' => ['route model binding', 'missing', '404', 'routing'],
        ],
        [
            'slug' => 'chon-response-format-bang-expectsjson',
            'title' => 'Dùng expectsJson để xử lý content negotiation',
            'category' => 'routing',
            'summary' => 'Kiểm tra client có mong đợi JSON dựa trên header Accept thay vì chỉ nhìn URL.',
            'explanation' => '`expectsJson()` diễn đạt mong đợi response của client và hữu ích khi middleware hoặc exception handling cần phân biệt browser với API consumer. Đây là content negotiation, không phải authentication hay dấu hiệu tin cậy của request.',
            'pitfall' => 'Header `Accept` do client kiểm soát; không dùng nó để cấp quyền hoặc bỏ qua CSRF/auth. Với API ổn định, ưu tiên route/middleware và response contract rõ thay vì rải nhánh format ở mọi controller.',
            'code' => <<<'PHP'
if ($request->expectsJson()) {
    return response()->json([
        'message' => 'Tài nguyên không tồn tại.',
    ], 404);
}

return response()->view('errors.404', status: 404);
PHP,
            'keywords' => ['expectsJson', 'Accept header', 'content negotiation', 'API response'],
        ],
        [
            'slug' => 'khai-bao-rate-limiter-theo-identity',
            'title' => 'Định nghĩa rate limit theo user hoặc client identity',
            'category' => 'routing',
            'summary' => 'Chia quota theo định danh phù hợp thay vì một ngưỡng chung cho mọi client.',
            'explanation' => 'Named limiter gom policy vào một nơi và middleware route chỉ cần tham chiếu tên. Key có thể dựa trên user ID hoặc IP cho khách; API key/tenant thường là định danh tốt hơn IP khi có nhiều client sau cùng một NAT.',
            'pitfall' => 'Dùng cache store chia sẻ giữa application instances để giới hạn có hiệu lực toàn cụm. IP chỉ đáng tin khi trusted proxy cấu hình đúng; chọn quota theo abuse model và trả `Retry-After`/429 đúng contract.',
            'code' => <<<'PHP'
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('exports', function (Request $request) {
    $key = $request->user()?->getAuthIdentifier()
        ?? $request->ip();

    return Limit::perMinute(10)->by($key);
});

Route::post('/exports', ExportController::class)
    ->middleware('throttle:exports');
PHP,
            'keywords' => ['RateLimiter', 'throttle', '429', 'distributed cache'],
        ],
        [
            'slug' => 'xac-dinh-validation-phu-thuoc-nhieu-field-sau-rules',
            'title' => 'Dùng after validation cho invariant nhiều trường',
            'category' => 'validation',
            'summary' => 'Kiểm tra quy tắc liên trường sau khi các rule cơ bản đã xác thực kiểu và định dạng.',
            'explanation' => 'Một số invariant cần kết hợp nhiều giá trị, ví dụ tổng phân bổ phải bằng 100 hoặc ngày kết thúc sau ngày bắt đầu. Callback sau-validation chạy trên validator và có thể thêm lỗi field cụ thể mà không nhồi logic phức tạp vào một rule string.',
            'pitfall' => 'Callback vẫn phải xử lý input thiếu hoặc sai kiểu an toàn; không giả định rule trước đã thành công. Với invariant domain dùng ở nhiều entry point, đưa logic vào domain/service layer và để validation phản hồi sớm cho client.',
            'code' => <<<'PHP'
public function withValidator(\Illuminate\Contracts\Validation\Validator $validator): void
{
    $validator->after(function ($validator): void {
        $data = $validator->getData();
        $errors = $validator->errors();

        if ($errors->has('starts_at') || $errors->has('ends_at')) {
            return;
        }

        if (filled($data['starts_at'] ?? null) && filled($data['ends_at'] ?? null)
            && Carbon\CarbonImmutable::parse($data['ends_at'])
                ->lessThanOrEqualTo(Carbon\CarbonImmutable::parse($data['starts_at']))) {
            $validator->errors()->add('ends_at', 'Ngày kết thúc phải sau ngày bắt đầu.');
        }
    });
}
PHP,
            'keywords' => ['Validator::after', 'cross-field validation', 'FormRequest', 'invariant'],
        ],
        [
            'slug' => 'recycle-model-trong-factory-de-tai-su-dung-fixture',
            'title' => 'Dùng recycle để tái sử dụng model trong factory graph',
            'category' => 'factories',
            'summary' => 'Gắn nhiều model con vào cùng một model cha đã tạo sẵn trong test hoặc seeder.',
            'explanation' => '`recycle` cung cấp instance đã có để factory dùng lại khi tạo quan hệ. Điều này giúp fixture thể hiện rõ nhiều đơn hàng cùng thuộc một account mà không tạo nhầm account mới cho từng order.',
            'pitfall' => 'Chỉ tái sử dụng model có trạng thái phù hợp; test isolation vẫn cần rõ ràng. Factory không thay invariant database, và fixture lớn nên tránh tạo quan hệ sâu ngoài nhu cầu test.',
            'code' => <<<'PHP'
$account = Account::factory()->create();

$orders = Order::factory()
    ->count(3)
    ->recycle($account)
    ->create();

expect($orders->pluck('account_id')->unique())
    ->toHaveCount(1);
PHP,
            'keywords' => ['factory recycle', 'test fixtures', 'relationships', 'seeders'],
        ],
        [
            'slug' => 'tach-tap-hop-bang-partition-thay-vi-filter-lap-lai',
            'title' => 'Dùng partition để chia collection thành hai nhóm',
            'category' => 'collections',
            'summary' => 'Tạo nhóm đạt và không đạt một predicate trong một lần duyệt collection.',
            'explanation' => '`partition` trả về hai collection theo điều kiện, phù hợp khi xử lý cả hai nhánh như gửi thông báo thành công và báo lỗi import. Predicate có thể là callback hoặc điều kiện key/value.',
            'pitfall' => 'Collection đã ở memory; `partition` không phù hợp để tải bảng lớn vào ứng dụng. Đẩy filter xuống SQL hoặc xử lý stream theo chunk khi số lượng không bị giới hạn.',
            'code' => <<<'PHP'
[$validRows, $invalidRows] = collect($rows)
    ->partition(fn (array $row) => filled($row['email'] ?? null));

if ($invalidRows->isNotEmpty()) {
    report(new InvalidImportRows($invalidRows->keys()->all()));
}
PHP,
            'keywords' => ['Collection partition', 'filter', 'import', 'memory'],
        ],
        [
            'slug' => 'kiem-tra-collection-co-dung-mot-phan-tu',
            'title' => 'Dùng containsOneItem khi cần đúng một phần tử',
            'category' => 'collections',
            'summary' => 'Phân biệt rõ collection có một phần tử với collection rỗng hoặc có nhiều phần tử.',
            'explanation' => '`containsOneItem()` kiểm tra cardinality bằng một cách diễn đạt trực tiếp; dạng callback cho phép kiểm tra đúng một item thỏa predicate. Nó tránh lỗi logic khi chỉ dùng `isNotEmpty()` nhưng nghiệp vụ yêu cầu duy nhất.',
            'pitfall' => 'Trên collection đã materialize, kiểm tra này không chứng minh dữ liệu database là unique ở mọi thời điểm. Dùng unique constraint cho invariant lưu trữ và query giới hạn phù hợp khi tập kết quả lớn.',
            'code' => <<<'PHP'
$matchingLines = collect($rows)
    ->filter(fn (array $row) => $row['sku'] === $requestedSku);

if (! $matchingLines->containsOneItem()) {
    throw ValidationException::withMessages([
        'sku' => 'SKU phải xuất hiện đúng một lần trong file.',
    ]);
}
PHP,
            'keywords' => ['containsOneItem', 'cardinality', 'Collection', 'uniqueness'],
        ],
        [
            'slug' => 'doc-va-xoa-session-value-bang-pull',
            'title' => 'Dùng pull để đọc rồi xóa session value một lần',
            'category' => 'helpers',
            'summary' => 'Tiêu thụ flash-like state mà không để key tiếp tục tồn tại trong session.',
            'explanation' => '`session()->pull()` trả giá trị hiện tại và xóa key trong cùng thao tác, phù hợp với token trạng thái dùng một lần hoặc thông báo cần consume. Giá trị mặc định giúp xử lý trường hợp key không tồn tại.',
            'pitfall' => 'Session không phải kho hàng đợi bảo đảm exactly-once trong môi trường đồng thời. Không dùng thao tác này thay nonce/chữ ký bảo mật hoặc cơ chế idempotency cho giao dịch quan trọng.',
            'code' => <<<'PHP'
$notice = session()->pull('checkout.notice');

if ($notice !== null) {
    return view('checkout.complete', ['notice' => $notice]);
}
PHP,
            'keywords' => ['session pull', 'one-time value', 'flash', 'state'],
        ],
        [
            'slug' => 'dispatch-after-response-chi-cho-cong-viec-khong-can-bao-dam',
            'title' => 'Dùng dispatchAfterResponse cho tác vụ phụ ngắn',
            'category' => 'queue',
            'summary' => 'Trả response trước rồi chạy công việc nhỏ trong cùng process web.',
            'explanation' => 'Dispatch after response hữu ích cho tác vụ không ảnh hưởng kết quả người dùng và đủ ngắn để chạy sau khi response được gửi. Nó giảm thời gian chờ cảm nhận mà không cần worker queue riêng cho tác vụ đó.',
            'pitfall' => 'Tác vụ vẫn chạy trong process web và không có durability/retry như queue worker; deploy hoặc process termination có thể làm mất việc. Dùng queue thật cho email quan trọng, tích hợp ngoài, tác vụ dài hoặc cần retry.',
            'code' => <<<'PHP'
use App\Jobs\RecordPageView;

RecordPageView::dispatchAfterResponse($page->id, $request->user()?->id);

return response()->view('pages.show', ['page' => $page]);
PHP,
            'keywords' => ['dispatchAfterResponse', 'queue', 'latency', 'durability'],
        ],
        [
            'slug' => 'ma-hoa-payload-job-co-chua-du-lieu-nhay-cam',
            'title' => 'Mã hóa payload job khi queue chứa dữ liệu nhạy cảm',
            'category' => 'queue',
            'summary' => 'Yêu cầu Laravel encrypt job payload trước khi ghi vào queue backend.',
            'explanation' => 'Job triển khai `ShouldBeEncrypted` để framework mã hóa payload trong quá trình serialize/enqueue. Điều này giảm khả năng người có quyền đọc queue storage thấy trực tiếp thuộc tính nhạy cảm của job.',
            'pitfall' => 'Encryption không thay quyền truy cập queue, TLS, quản lý khóa hay giảm thiểu dữ liệu. Worker cần cùng khả năng giải mã; rotation/mất `APP_KEY` có thể khiến job đang tồn không xử lý được.',
            'code' => <<<'PHP'
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeliverPrivateReport implements ShouldQueue, ShouldBeEncrypted
{
    public function __construct(public int $reportId) {}

    public function handle(): void
    {
        // Tải report theo quyền của service rồi gửi qua kênh được phép.
    }
}
PHP,
            'keywords' => ['ShouldBeEncrypted', 'queue payload', 'PII', 'APP_KEY'],
        ],
        [
            'slug' => 'preview-mailable-truoc-khi-gui',
            'title' => 'Preview Mailable để kiểm tra nội dung email',
            'category' => 'mail',
            'summary' => 'Render mailable trong browser hoặc test trước khi gửi tới người nhận thật.',
            'explanation' => 'Preview giúp rà subject, layout, localization và dữ liệu template mà không phải gửi email. Có thể dùng route nội bộ được bảo vệ hoặc mail preview workflow trong môi trường development.',
            'pitfall' => 'Không để route preview public hoặc dùng dữ liệu production nhạy cảm. Tắt/giới hạn tính năng này ngoài development và kiểm tra queued mailable bằng mail fake trong test.',
            'code' => <<<'PHP'
Route::get('/_dev/mail/invoice', function () {
    abort_unless(app()->environment('local'), 404);

    return new InvoiceReadyMail(Invoice::factory()->make());
});
PHP,
            'keywords' => ['Mailable preview', 'mail testing', 'email template', 'development'],
        ],
        [
            'slug' => 'dung-cache-lock-cho-critical-section-chia-se',
            'title' => 'Dùng cache lock để tuần tự hóa critical section',
            'category' => 'cache',
            'summary' => 'Ngăn nhiều process cùng chạy một đoạn thao tác không thể xử lý song song.',
            'explanation' => 'Atomic lock của cache hữu ích khi cần loại trừ lẫn nhau giữa web workers hoặc server instances, chẳng hạn tạo snapshot theo tenant. `block` chờ trong giới hạn; callback được thực hiện sau khi đã lấy lock và lock được giải phóng khi callback kết thúc.',
            'pitfall' => 'Tất cả instances phải dùng cache store hỗ trợ lock và cùng backend. Đặt lease đủ dài nhưng hữu hạn, giữ critical section ngắn; lock không thay transaction hay unique constraint và vẫn cần xử lý timeout/failure.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Cache;

$result = Cache::lock("tenant:{$tenantId}:snapshot", 30)
    ->block(5, fn () => $snapshotService->rebuild($tenantId));
PHP,
            'keywords' => ['Cache::lock', 'atomic lock', 'critical section', 'distributed systems'],
        ],
        [
            'slug' => 'cursor-pagination-cho-danh-sach-lon',
            'title' => 'Dùng cursor pagination cho danh sách thay đổi liên tục',
            'category' => 'database',
            'summary' => 'Tránh offset lớn và giảm bỏ sót do dữ liệu chèn mới giữa các trang.',
            'explanation' => 'Cursor pagination dựa trên giá trị của hàng cuối thay vì đếm và bỏ qua toàn bộ offset trước đó. Nó phù hợp với feed hoặc bảng lớn có thứ tự ổn định, thường cho hiệu năng tốt hơn khi truy cập sâu vào danh sách.',
            'pitfall' => 'Thứ tự phải deterministic và có cột tie-breaker duy nhất; tạo composite index khớp filter/order. Cursor pagination không cung cấp số trang tổng và chỉ hỗ trợ một số kiểu order/filter.',
            'code' => <<<'PHP'
$events = Event::query()
    ->where('tenant_id', $tenantId)
    ->orderByDesc('created_at')
    ->orderByDesc('id')
    ->cursorPaginate(50)
    ->withQueryString();
PHP,
            'keywords' => ['cursorPaginate', 'large dataset', 'offset pagination', 'index'],
        ],
        [
            'slug' => 'kiem-tra-input-co-mot-trong-cac-key',
            'title' => 'Dùng hasAny để nhận diện một trong nhiều input',
            'category' => 'routing',
            'summary' => 'Kiểm tra key tồn tại trong request mà không tự liệt kê các nhánh điều kiện.',
            'explanation' => '`hasAny` trả về true khi ít nhất một key có mặt trong input; nó kiểm tra sự hiện diện chứ không khẳng định giá trị hợp lệ hay khác rỗng. Đây là cách rõ ràng để chọn chế độ xử lý dựa trên một nhóm tham số tùy chọn.',
            'pitfall' => 'Không dùng kiểm tra presence thay validation. Giá trị có thể là null, chuỗi rỗng hoặc sai kiểu; validate allowlist và kiểu trước khi đưa vào query hoặc quyết định quyền.',
            'code' => <<<'PHP'
if ($request->hasAny(['email', 'phone'])) {
    $validated = $request->validate([
        'email' => ['sometimes', 'nullable', 'email'],
        'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
    ]);
}
PHP,
            'keywords' => ['hasAny', 'request input', 'presence', 'validation'],
        ],
        [
            'slug' => 'dung-schedule-skip-cho-cong-viec-co-dieu-kien',
            'title' => 'Dùng skip để bỏ lần chạy scheduler không phù hợp',
            'category' => 'console',
            'summary' => 'Đặt điều kiện chạy ngay trên lịch thay vì rải điều kiện trong command.',
            'explanation' => '`skip` giữ policy lịch chạy gần với khai báo schedule. Nó hữu ích khi task không cần thực hiện ngày nghỉ, khi hệ thống đang ở maintenance hoặc khi một feature flag tạm tắt công việc.',
            'pitfall' => 'Điều kiện phải rẻ và có kết quả nhất quán trên mọi scheduler instance. `skip` không thay `withoutOverlapping`/`onOneServer`; log hoặc metric trạng thái skipped nếu vận hành cần phân biệt với task không được schedule.',
            'code' => <<<'PHP'
Schedule::command('reports:reconcile')
    ->dailyAt('02:00')
    ->skip(fn () => app()->isDownForMaintenance())
    ->withoutOverlapping();
PHP,
            'keywords' => ['Schedule skip', 'scheduler', 'maintenance mode', 'conditional task'],
        ],
        [
            'slug' => 'regenerate-session-sau-khi-dang-nhap',
            'title' => 'Regenerate session ID sau khi xác thực thành công',
            'category' => 'auth',
            'summary' => 'Ngăn session fixation khi danh tính trong session chuyển từ guest sang authenticated.',
            'explanation' => 'Sau khi credentials hợp lệ, session ID nên được rotate để kẻ tấn công không thể giữ trước một session ID rồi chờ nạn nhân đăng nhập vào cùng session đó. Laravel starter kits thực hiện bước này trong luồng login.',
            'pitfall' => 'Chỉ regenerate sau khi authentication thành công. Khi logout, invalidate session và regenerate CSRF token; không tự triển khai password verification thay guard/provider.',
            'code' => <<<'PHP'
if (Auth::attempt($request->validated())) {
    $request->session()->regenerate();

    return redirect()->intended('/dashboard');
}

return back()->withErrors([
    'email' => 'Thông tin đăng nhập không hợp lệ.',
])->onlyInput('email');
PHP,
            'keywords' => ['session fixation', 'session regenerate', 'Auth::attempt', 'authentication'],
        ],
        [
            'slug' => 'dung-auth-once-cho-xac-thuc-khong-tao-session',
            'title' => 'Dùng Auth::once cho xác thực stateless trong một request',
            'category' => 'auth',
            'summary' => 'Xác thực credentials cho request hiện tại mà không đăng nhập vào session.',
            'explanation' => '`once` xác thực qua guard trong request hiện tại nhưng không tạo cookie/session đăng nhập lâu dài. Nó chỉ phù hợp với luồng stateless có contract riêng; với API hiện đại, ưu tiên guard/token strategy được thiết kế cho API.',
            'pitfall' => 'Không dùng `once` thay cơ chế token có expiry/revocation cho API, và không giả định danh tính còn tồn tại ở request tiếp theo. Rate limit và audit vẫn cần thiết.',
            'code' => <<<'PHP'
if (Auth::once([
    'email' => $request->string('email')->toString(),
    'password' => $request->input('password'),
])) {
    return response()->noContent();
}

return response()->json(['message' => 'Unauthorized'], 401);
PHP,
            'keywords' => ['Auth::once', 'stateless authentication', 'guard', 'session'],
        ],
        [
            'slug' => 'when-counted-serialize-aggregate-khi-da-query',
            'title' => 'Dùng whenCounted để serialize aggregate có điều kiện',
            'category' => 'api',
            'summary' => 'Chỉ đưa count vào JSON khi endpoint chủ động yêu cầu aggregate đó.',
            'explanation' => '`whenCounted` phối hợp với `withCount` để Resource không tự phát sinh query và không làm mọi endpoint mang cùng một trường aggregate. Controller kiểm soát projection; Resource kiểm tra trường đã được tải trước khi serialize.',
            'pitfall' => 'Count có thể đắt trên quan hệ lớn và nhiều filter; tạo index phù hợp, giới hạn query và chỉ thêm count khi client/use case cần. Tránh để API contract lúc có lúc không nếu consumer không hỗ trợ trường tùy chọn.',
            'code' => <<<'PHP'
class ProjectResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}

Project::query()->withCount('tasks')->get();
PHP,
            'keywords' => ['whenCounted', 'withCount', 'API Resource', 'aggregate'],
        ],
        [
            'slug' => 'doc-file-lon-bang-stream-thay-vi-load-vao-memory',
            'title' => 'Đọc file lớn bằng stream từ Storage',
            'category' => 'filesystem',
            'summary' => 'Xử lý từng dòng file mà không nạp toàn bộ nội dung vào bộ nhớ ứng dụng.',
            'explanation' => '`readStream` trả stream resource để parser có thể xử lý dữ liệu tuần tự. Đây là lựa chọn phù hợp cho CSV lớn lưu trên local hoặc cloud disk khi tác vụ có thể tiến hành theo từng dòng/chunk.',
            'pitfall' => 'Luôn kiểm tra resource mở thành công và đóng trong `finally`. Giới hạn kích thước, thời gian và loại file; stream giảm memory nhưng không tự bảo vệ khỏi CSV độc hại hoặc dữ liệu sai schema.',
            'code' => <<<'PHP'
$stream = Storage::disk('s3')->readStream($path);

if (! is_resource($stream)) {
    throw new RuntimeException('Không thể mở file import.');
}

try {
    while (($row = fgetcsv($stream)) !== false) {
        $importer->process($row);
    }
} finally {
    fclose($stream);
}
PHP,
            'keywords' => ['Storage readStream', 'large files', 'CSV import', 'memory'],
        ],
        [
            'slug' => 'gan-attachment-tu-storage-disk',
            'title' => 'Đính kèm file từ Storage disk mà không tạo bản sao cục bộ',
            'category' => 'mail',
            'summary' => 'Khai báo attachment theo disk và path để mailer tải file khi build message.',
            'explanation' => '`Attachment::fromStorageDisk` giữ nguồn file gắn với abstraction Storage thay vì buộc ứng dụng tự tạo local temp file. Điều này hữu ích khi file nằm trên private cloud disk và cần gửi trong mailable.',
            'pitfall' => 'Kiểm tra quyền truy cập và sự tồn tại của file trước khi enqueue; queued mail xử lý sau nên file phải còn tồn tại đến lúc worker chạy. Với file lớn, cân nhắc link tải ký thời hạn thay vì gửi attachment.',
            'code' => <<<'PHP'
use Illuminate\Mail\Mailables\Attachment;

public function attachments(): array
{
    return [
        Attachment::fromStorageDisk('private', $this->invoice->pdf_path)
            ->as('invoice.pdf')
            ->withMime('application/pdf'),
    ];
}
PHP,
            'keywords' => ['Attachment::fromStorageDisk', 'Mailable', 'private disk', 'email'],
        ],
        [
            'slug' => 'gioi-han-so-record-moi-quan-he-duoc-eager-load',
            'minimum_laravel' => '11.0',
            'title' => 'Giới hạn số record eager load cho mỗi parent',
            'category' => 'eloquent',
            'summary' => 'Tải một số quan hệ gần nhất cho từng model cha thay vì toàn bộ lịch sử.',
            'explanation' => 'Eager loading có thể loại N+1 nhưng vẫn tải quá nhiều hàng nếu mỗi parent có lịch sử dài. Giới hạn quan hệ giúp API chỉ lấy phần cần hiển thị, như ba bình luận mới nhất cho mỗi bài viết.',
            'pitfall' => 'Dùng order ổn định và xác nhận phiên bản Laravel/database hỗ trợ per-parent eager-load limit theo cách mong muốn. Nếu cần tổng count, query count riêng; đừng cắt dữ liệu rồi gọi đó là toàn bộ quan hệ.',
            'code' => <<<'PHP'
$posts = Post::query()
    ->with(['comments' => fn ($query) => $query
        ->latest('created_at')
        ->latest('id')
        ->limit(3)])
    ->latest('published_at')
    ->paginate(20);
PHP,
            'keywords' => ['eager loading limit', 'N+1', 'relationship pagination', 'memory'],
        ],
        [
            'slug' => 'logout-vo-hieu-hoa-session-va-csrf-token-cu',
            'title' => 'Invalidate session khi logout',
            'category' => 'auth',
            'summary' => 'Thu hồi session hiện tại và thay CSRF token sau khi đăng xuất.',
            'explanation' => 'Gọi guard logout chỉ xóa danh tính khỏi guard; session cũ vẫn cần được invalidate và CSRF token cần được rotate. Chuỗi thao tác này tránh giữ lại session state sau khi người dùng kết thúc phiên.',
            'pitfall' => 'Không invalidate session trước khi logout guard vì guard có thể còn cần session để xóa trạng thái. Với logout mọi thiết bị, thu hồi remember token và session persistence riêng theo thiết kế ứng dụng.',
            'code' => <<<'PHP'
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController
{
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
PHP,
            'keywords' => ['logout', 'session invalidation', 'CSRF token', 'authentication'],
        ],
        [
            'slug' => 'luu-upload-vao-private-disk-voi-ten-do-storage-cap',
            'title' => 'Lưu upload bằng Storage và tên file do hệ thống tạo',
            'category' => 'filesystem',
            'summary' => 'Dùng disk abstraction để lưu file private mà không tin filename từ client.',
            'explanation' => '`putFile` tạo tên duy nhất và stream file lên disk đã chọn, tránh ghép đường dẫn từ tên file do người dùng gửi. Lưu path trả về vào database; controller có thể phát hành temporary URL sau khi kiểm tra quyền truy cập.',
            'pitfall' => 'Validate MIME, kích thước và quyền upload trước khi ghi. Dùng disk private cho tài liệu nhạy cảm; không coi extension hoặc `Content-Type` do client gửi là bằng chứng loại file thật.',
            'code' => <<<'PHP'
use Illuminate\Support\Facades\Storage;

$path = Storage::disk('private')->putFile(
    "invoices/{$invoice->getKey()}",
    $request->file('document'),
);

if ($path === false) {
    throw new RuntimeException('Không thể lưu tài liệu.');
}

$invoice->update(['document_path' => $path]);
PHP,
            'keywords' => ['Storage::putFile', 'upload', 'private disk', 'filename security'],
        ],
        [
            'slug' => 'expand-contract-cho-thay-doi-schema-khong-downtime',
            'title' => 'Dùng expand-contract khi đổi schema đang phục vụ traffic',
            'category' => 'migrations',
            'summary' => 'Tách thay đổi schema thành các bước tương thích với cả phiên bản ứng dụng cũ và mới.',
            'explanation' => 'Deploy có thể chạy song song code cũ và mới. Thêm cột nullable trước, deploy code ghi/đọc tương thích, backfill theo batch, xác minh dữ liệu rồi mới áp constraint hoặc xóa cột cũ trong một release sau. Mỗi bước có thể rollback độc lập hơn một migration phá hủy đồng thời.',
            'pitfall' => 'Khả năng DDL online phụ thuộc engine, kích thước bảng và phiên bản; thêm index hoặc đổi nullability vẫn có thể lock. Đo trên dữ liệu gần production, kiểm tra replica lag và không gộp backfill toàn bảng vào transaction migration dài.',
            'code' => <<<'PHP'
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Release A: thêm cột tương thích, chưa bắt buộc dữ liệu.
Schema::table('users', function (Blueprint $table): void {
    $table->string('display_name')->nullable();
});

// Sau khi code mới đã được deploy, backfill theo chunk.
User::query()
    ->whereNull('display_name')
    ->chunkById(500, function ($users): void {
        foreach ($users as $user) {
            $user->update(['display_name' => $user->name]);
        }
    });

// Release sau: xác minh xong mới áp NOT NULL / xóa cột cũ.
PHP,
            'keywords' => ['expand contract', 'zero downtime', 'schema migration', 'backfill'],
        ],
        [
            'slug' => 'map-loi-provider-sang-domain-exception-tai-boundary',
            'title' => 'Chuyển lỗi provider thành domain exception tại integration boundary',
            'category' => 'errors',
            'summary' => 'Không để controller và domain layer phụ thuộc trực tiếp exception của SDK bên ngoài.',
            'explanation' => 'Integration adapter là nơi biết chi tiết timeout, status code và exception của provider. Chuyển lỗi ở boundary thành exception của ứng dụng, giữ nguyên exception gốc làm `previous`; tầng gọi có thể quyết định retry, trả 503 hoặc fallback mà không gắn với SDK cụ thể.',
            'pitfall' => 'Chỉ chuyển đổi lỗi đã hiểu và phân loại. Không bắt `Throwable` rồi biến mọi bug thành lỗi provider tạm thời; lỗi lập trình phải tiếp tục nổi lên và được báo cáo.',
            'code' => <<<'PHP'
use App\Exceptions\PaymentGatewayUnavailable;
use Illuminate\Http\Client\ConnectionException;

try {
    return $this->gateway->charge($paymentData);
} catch (ConnectionException $exception) {
    throw new PaymentGatewayUnavailable(
        'Payment gateway connection failed.',
        previous: $exception,
    );
}
PHP,
            'keywords' => ['exception translation', 'integration boundary', 'domain exception', 'provider failure'],
        ],
        [
            'slug' => 'render-domain-exception-bang-response-http-ro-rang',
            'title' => 'Render domain exception thành HTTP response tại exception boundary',
            'category' => 'errors',
            'summary' => 'Ánh xạ lỗi nghiệp vụ sang status/JSON response nhất quán mà không trộn vào từng controller.',
            'explanation' => 'Exception handler có thể chuyển exception đã biết thành status và payload phù hợp. Với API, một nơi render tập trung giúp giữ contract ổn định; request không phải JSON có thể tiếp tục dùng renderer mặc định bằng cách trả `null` từ callback.',
            'pitfall' => 'Chỉ expose thông điệp an toàn đã thiết kế cho client. Không trả nội dung exception, SQL, provider response hoặc stack trace trong production; vẫn report lỗi hạ tầng với context nội bộ.',
            'code' => <<<'PHP'
use App\Exceptions\PaymentGatewayUnavailable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (
            PaymentGatewayUnavailable $exception,
            Request $request,
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Dịch vụ thanh toán tạm thời không khả dụng.',
                ], 503);
            }

            return null;
        });
    })
    ->create();
PHP,
            'keywords' => ['exception rendering', 'HTTP 503', 'API error contract', 'Laravel bootstrap'],
        ],
        [
            'slug' => 'assert-http-request-gui-di-dung-contract-trong-test',
            'title' => 'Assert outbound HTTP request theo contract trong test',
            'category' => 'testing',
            'summary' => 'Kiểm tra method, URL và payload gửi tới upstream thay vì chỉ fake response.',
            'explanation' => '`Http::fake` cô lập network, còn `Http::assertSent` xác nhận adapter thực sự phát request đúng endpoint và nội dung. Assert contract này giúp phát hiện đổi tên field, sai method hoặc bỏ header quan trọng trước khi tích hợp provider.',
            'pitfall' => 'Không assert header chứa secret nguyên văn nếu có thể xác nhận sự hiện diện hoặc scope an toàn hơn. Fake response cho cả success và lỗi; không để test phụ thuộc mạng thật.',
            'code' => <<<'PHP'
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

Http::fake([
    'https://billing.example.test/charges' => Http::response(['id' => 'ch_123'], 201),
]);

$service->charge($payment);

Http::assertSent(fn (Request $request) =>
    $request->method() === 'POST'
    && $request->url() === 'https://billing.example.test/charges'
    && $request['amount'] === 2500
);
PHP,
            'keywords' => ['Http::assertSent', 'HTTP fake', 'integration test', 'API contract'],
        ],
    ],
];
