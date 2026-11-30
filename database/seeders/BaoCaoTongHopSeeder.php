<?php

namespace Database\Seeders;

use App\Services\Documents\DocumentDeduplicationEvaluator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use ZipArchive;

class BaoCaoTongHopSeeder extends Seeder
{
    private array $enumCache = [];

    public function run(): void
    {
        $now = now();
        $this->ensureStorageDirectories();

        // 1. DANH MỤC 8 KHOA & 43 NGÀNH ĐÀO TẠO CHÍNH QUY AGU
        $facultyIds = $this->seedFaculties($now);
        $majorIds   = $this->seedMajors($facultyIds, $now);
        $courseIds  = $this->seedCoursesAndMappings($facultyIds, $majorIds, $now);

        // 2. HỆ THỐNG TÀI KHOẢN (40 TÀI KHOẢN MỚI + GIỮ NGUYÊN ADMIN TỐI CAO)
        $users = $this->seedUsersAndRawStudents($facultyIds, $now);

        // 3. HỒ SƠ KYC CỰU SINH VIÊN (5 ĐÃ DUYỆT + 5 CHỜ DUYỆT KÈM ẢNH PNG/JPG THẬT)
        $this->seedKycRequests($users, $now);

        // 4. KHO TÀI LIỆU VẬT LÝ (.PDF, .DOCX, FILE SAI ĐỊNH DẠNG) & CÁC LUỒNG NGHIỆP VỤ
        $docs = $this->seedDocumentsAndInteractions($courseIds, $users, $now);

        // 5. ĐÁNH GIÁ MÔN HỌC, BÌNH CHỌN & TỪ ĐIỂN TỪ CẤM
        $reviewIds = $this->seedReviewsAndBannedWords($courseIds, $users, $now);

        // 6. VÍ ĐIỂM, SỔ CÁI GIAO DỊCH & SĂN THƯỞNG TÀI LIỆU (BOUNTY + CHỈNH SỬA ĐÓNG GÓP)
        $this->seedWalletsAndBounties($courseIds, $users, $docs, $now);

        // 7. TRUNG TÂM BÁO CÁO HỢP NHẤT, LỊCH SỬ TÀI KHOẢN, KIỂM TOÁN & THÔNG BÁO
        $this->seedModerationAuditAndNotifications($users, $docs, $reviewIds, $now);

        $this->command->info('Hoàn tất nạp toàn bộ dữ liệu báo cáo tổng hợp cho AGU Academic Hub!');
    }

    private function ensureStorageDirectories(): void
    {
        File::ensureDirectoryExists(storage_path('app/private/documents'));
        File::ensureDirectoryExists(storage_path('app/private/private/kyc'));
    }

    private function pickEnum(string $table, string $column, array $candidates, string $fallback): string
    {
        $key = "{$table}.{$column}";
        if (! isset($this->enumCache[$key])) {
            $col = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$column]);
            $this->enumCache[$key] = $col ? (string) $col->Type : '';
        }

        $type = $this->enumCache[$key];
        if (str_contains(strtolower($type), 'int')) {
            return '1';
        }
        if (! str_starts_with(strtolower($type), 'enum(')) {
            return $candidates[0] ?? $fallback;
        }

        foreach ($candidates as $candidate) {
            if (str_contains($type, "'{$candidate}'")) {
                return $candidate;
            }
        }

        if (preg_match("/'([^']+)'/", $type, $matches)) {
            return $matches[1];
        }

        return $fallback;
    }

    private function seedFaculties($now): array
    {
        $faculties = [
            ['id' => 1, 'ky_hieu' => 'CNTT', 'ten' => 'Khoa Công nghệ thông tin'],
            ['id' => 2, 'ky_hieu' => 'KT',   'ten' => 'Khoa Kinh tế – Quản trị kinh doanh'],
            ['id' => 3, 'ky_hieu' => 'SP',   'ten' => 'Khoa Sư phạm'],
            ['id' => 4, 'ky_hieu' => 'NN',   'ten' => 'Khoa Nông nghiệp – Tài nguyên thiên nhiên'],
            ['id' => null, 'ky_hieu' => 'LHCT', 'ten' => 'Khoa Luật và Khoa học chính trị'],
            ['id' => null, 'ky_hieu' => 'KTMT', 'ten' => 'Khoa Kỹ thuật – Công nghệ – Môi trường'],
            ['id' => null, 'ky_hieu' => 'NNG',  'ten' => 'Khoa Ngoại ngữ'],
            ['id' => null, 'ky_hieu' => 'DLVH', 'ten' => 'Khoa Du lịch và Văn hóa – Nghệ thuật'],
        ];

        $ids = [];
        foreach ($faculties as $f) {
            if ($f['id'] !== null && DB::table('khoa')->where('ma_khoa', $f['id'])->exists()) {
                DB::table('khoa')->where('ma_khoa', $f['id'])->update([
                    'ky_hieu_khoa' => $f['ky_hieu'],
                    'ten_khoa'     => $f['ten'],
                    'ngay_xoa_tam' => null,
                    'updated_at'   => $now,
                ]);
                $ids[$f['ky_hieu']] = $f['id'];
            } else {
                $existing = DB::table('khoa')->where('ky_hieu_khoa', $f['ky_hieu'])->first();
                if ($existing) {
                    DB::table('khoa')->where('ma_khoa', $existing->ma_khoa)->update([
                        'ten_khoa'     => $f['ten'],
                        'ngay_xoa_tam' => null,
                        'updated_at'   => $now,
                    ]);
                    $ids[$f['ky_hieu']] = $existing->ma_khoa;
                } else {
                    $ids[$f['ky_hieu']] = DB::table('khoa')->insertGetId([
                        'ky_hieu_khoa' => $f['ky_hieu'],
                        'ten_khoa'     => $f['ten'],
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }

        return $ids;
    }

    private function seedMajors(array $facultyIds, $now): array
    {
        $majors = [
            // 4 ngành cập nhật đè ID 1..4
            ['id' => 1, 'khoa' => 'CNTT', 'code' => 'DTH', 'ten' => 'Công nghệ Thông tin', 'mo_ta' => 'Mã ngành tuyển sinh: 7480201 (480201). Đào tạo cử nhân CNTT, phát triển phần mềm, mạng, dữ liệu và AI.'],
            ['id' => 2, 'khoa' => 'CNTT', 'code' => 'DPM', 'ten' => 'Kỹ thuật Phần mềm', 'mo_ta' => 'Mã ngành tuyển sinh: 480103. Phát triển hệ thống phần mềm, kiến trúc ứng dụng, kiểm thử và vận hành.'],
            ['id' => 3, 'khoa' => 'KT',   'code' => 'DQK', 'ten' => 'Quản trị Kinh doanh', 'mo_ta' => 'Mã ngành tuyển sinh: 340101. Quản trị chiến lược, marketing, nhân sự, tài chính, chuỗi cung ứng và khởi nghiệp.'],
            ['id' => 4, 'khoa' => 'NN',   'code' => 'DTS', 'ten' => 'Nuôi trồng Thủy sản', 'mo_ta' => 'Mã ngành tuyển sinh: 620301. Sản xuất giống, nuôi thương phẩm, dinh dưỡng, quản lý môi trường nước và bệnh thủy sản.'],

            // Khoa Kinh tế – Quản trị kinh doanh (còn 5 ngành)
            ['id' => null, 'khoa' => 'KT', 'code' => 'DKQ', 'ten' => 'Kinh tế Quốc tế', 'mo_ta' => 'Mã ngành tuyển sinh: 310106. Thương mại quốc tế, đầu tư, hội nhập kinh tế và logistics.'],
            ['id' => null, 'khoa' => 'KT', 'code' => 'DKT', 'ten' => 'Kế toán', 'mo_ta' => 'Mã ngành tuyển sinh: 340301. Kế toán tài chính, kế toán quản trị, kiểm toán, kế toán thuế và HTTT kế toán.'],
            ['id' => null, 'khoa' => 'KT', 'code' => 'DMK', 'ten' => 'Marketing', 'mo_ta' => 'Mã ngành tuyển sinh: 340115. Nghiên cứu thị trường, Marketing số, quản trị thương hiệu, PR và CRM.'],
            ['id' => null, 'khoa' => 'KT', 'code' => 'DTM', 'ten' => 'Thương mại Điện tử', 'mo_ta' => 'Mã ngành tuyển sinh: 340122. Tiếp thị số, quản trị sàn giao dịch, phân tích dữ liệu kinh doanh và thanh toán điện tử.'],
            ['id' => null, 'khoa' => 'KT', 'code' => 'DTN', 'ten' => 'Tài chính – Ngân hàng', 'mo_ta' => 'Mã ngành tuyển sinh: 340201. Phân tích đầu tư tài chính, nghiệp vụ ngân hàng số và hoạch định tài chính.'],

            // Khoa Sư phạm (13 ngành)
            ['id' => null, 'khoa' => 'SP', 'code' => 'DMN', 'ten' => 'Giáo dục Mầm non', 'mo_ta' => 'Mã ngành tuyển sinh: 140201. Đào tạo giáo viên mầm non, tâm lý trẻ em và tổ chức hoạt động giáo dục.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DGT', 'ten' => 'Giáo dục Tiểu học', 'mo_ta' => 'Mã ngành tuyển sinh: 140202. Đào tạo giáo viên tiểu học toàn diện và phương pháp dạy học tích cực.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DKD', 'ten' => 'Khoa học Dữ liệu', 'mo_ta' => 'Mã ngành tuyển sinh: 460108. Nền tảng toán học, lập trình Python/R, học máy, khai phá dữ liệu và dữ liệu lớn.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DDL', 'ten' => 'Sư phạm Địa lý', 'mo_ta' => 'Mã ngành tuyển sinh: 140219. Địa lý tự nhiên, địa lý kinh tế – xã hội và phương pháp giảng dạy.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DHH', 'ten' => 'Sư phạm Hóa học', 'mo_ta' => 'Mã ngành tuyển sinh: 140212. Giảng dạy hóa học, kỹ thuật phòng thí nghiệm và nghiên cứu khoa học giáo dục.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DKH', 'ten' => 'Sư phạm Khoa học tự nhiên', 'mo_ta' => 'Mã ngành tuyển sinh: 140247. Tích hợp Vật lý – Hóa học – Sinh học và phương pháp giáo dục STEM.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DLS', 'ten' => 'Sư phạm Lịch sử', 'mo_ta' => 'Mã ngành tuyển sinh: 140218. Lịch sử chuyên sâu, lý luận và phương pháp dạy học lịch sử.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DLD', 'ten' => 'Sư phạm Lịch sử – Địa lý', 'mo_ta' => 'Mã ngành tuyển sinh: 140249. Lịch sử – Địa lý chuyên sâu và phương pháp dạy học tích hợp THCS.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DNV', 'ten' => 'Sư phạm Ngữ văn', 'mo_ta' => 'Mã ngành tuyển sinh: 140217. Văn học, ngôn ngữ học và phương pháp giảng dạy Ngữ văn.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DSH', 'ten' => 'Sư phạm Sinh học', 'mo_ta' => 'Mã ngành tuyển sinh: 140213. Sinh học hiện đại (tế bào, di truyền, sinh thái) và lý luận dạy học.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DTO', 'ten' => 'Sư phạm Toán học', 'mo_ta' => 'Mã ngành tuyển sinh: 140209. Toán học chuyên sâu, tư duy logic và phương pháp giáo dục Toán học.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DVL', 'ten' => 'Sư phạm Vật lý', 'mo_ta' => 'Mã ngành tuyển sinh: 140211. Đào tạo giáo viên Vật lý, thí nghiệm vật lý phổ thông và STEM.'],
            ['id' => null, 'khoa' => 'SP', 'code' => 'DVH', 'ten' => 'Văn học', 'mo_ta' => 'Mã ngành tuyển sinh: 220130. Lý luận văn học chuyên sâu, nghiên cứu văn hóa và phân tích văn bản.'],

            // Khoa Nông nghiệp – Tài nguyên thiên nhiên (còn 11 ngành)
            ['id' => null, 'khoa' => 'NN', 'code' => 'DBV', 'ten' => 'Bảo vệ Thực vật', 'mo_ta' => 'Mã ngành tuyển sinh: 620112. Sinh lý, côn trùng, bệnh cây, quản lý dịch hại tổng hợp (IPM) và thuốc BVTV.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DCN', 'ten' => 'Chăn nuôi', 'mo_ta' => 'Mã ngành tuyển sinh: 620105. Dinh dưỡng, di truyền chọn giống, quản lý trang trại chăn nuôi và an toàn sinh học.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DNN', 'ten' => 'Công nghệ Nông nghiệp số', 'mo_ta' => 'Mã ngành tuyển sinh: 519002. Canh tác thông minh, AI, Machine Learning, Drone, IoT, GIS và viễn thám.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DST', 'ten' => 'Công nghệ sau thu hoạch', 'mo_ta' => 'Mã ngành tuyển sinh: 540104. Sinh lý sau thu hoạch, công nghệ bảo quản nông sản và kỹ thuật lạnh.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DCS', 'ten' => 'Công nghệ Sinh học', 'mo_ta' => 'Mã ngành tuyển sinh: 420201. Công nghệ sinh học y dược, nông nghiệp, môi trường, công nghệ gen và tin sinh học.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DTP', 'ten' => 'Công nghệ Thực phẩm', 'mo_ta' => 'Mã ngành tuyển sinh: 540101. Chế biến nông sản, thủy sản, đánh giá cảm quan, R&D và quản lý chất lượng.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DAT', 'ten' => 'Đảm bảo chất lượng và An toàn thực phẩm', 'mo_ta' => 'Mã ngành tuyển sinh: 7540106. Kiểm nghiệm phân tích thực phẩm, tiêu chuẩn ISO 22000 và HACCP.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DCT', 'ten' => 'Khoa học Cây trồng', 'mo_ta' => 'Mã ngành tuyển sinh: 620110. Canh tác lúa, cây ăn trái, rau màu, công nghệ giống và nông nghiệp công nghệ cao.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DKN', 'ten' => 'Kinh doanh Nông nghiệp số', 'mo_ta' => 'Mã ngành tuyển sinh: 340121. Marketing nông nghiệp số, thương mại điện tử, GIS và logistics nông sản.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DPT', 'ten' => 'Phát triển nông thôn', 'mo_ta' => 'Mã ngành tuyển sinh: 620116. Phát triển cộng đồng, kinh tế nông thôn, nông nghiệp hữu cơ và thích ứng biến đổi khí hậu.'],
            ['id' => null, 'khoa' => 'NN', 'code' => 'DTY', 'ten' => 'Thú y', 'mo_ta' => 'Mã ngành tuyển sinh: 640101 (Bác sĩ Thú y 5 năm). Bệnh học, dược lý, kiểm nghiệm và chẩn đoán điều trị thú y.'],

            // Khoa Luật và Khoa học chính trị (4 ngành)
            ['id' => null, 'khoa' => 'LHCT', 'code' => 'DCH', 'ten' => 'Chính trị học', 'mo_ta' => 'Mã ngành tuyển sinh: 310201. Hệ thống chính trị, chính sách công, quản trị nhà nước và quan hệ quốc tế.'],
            ['id' => null, 'khoa' => 'LHCT', 'code' => 'DGC', 'ten' => 'Giáo dục Chính trị', 'mo_ta' => 'Mã ngành tuyển sinh: 140205. Lý luận chính trị, giáo dục kinh tế – pháp luật và nghiệp vụ sư phạm.'],
            ['id' => null, 'khoa' => 'LHCT', 'code' => 'DLU', 'ten' => 'Luật', 'mo_ta' => 'Mã ngành tuyển sinh: 7380101 (380101). Luật Dân sự, Hành chính, Hình sự, Thương mại và pháp luật công nghệ số.'],
            ['id' => null, 'khoa' => 'LHCT', 'code' => 'DTR', 'ten' => 'Triết học', 'mo_ta' => 'Mã ngành tuyển sinh: 229001. Tri thức triết học, logic học, tư duy phản biện và phân tích xã hội.'],

            // Khoa Kỹ thuật – Công nghệ – Môi trường (3 ngành)
            ['id' => null, 'khoa' => 'KTMT', 'code' => 'DHC', 'ten' => 'Công nghệ Kỹ thuật Hóa học', 'mo_ta' => 'Mã ngành tuyển sinh: 510401. Vận hành quy trình công nghệ hóa học, kiểm soát chất lượng, hóa dược và vật liệu.'],
            ['id' => null, 'khoa' => 'KTMT', 'code' => 'DMT', 'ten' => 'Công nghệ Kỹ thuật Môi trường', 'mo_ta' => 'Mã ngành tuyển sinh: 510406. Công nghệ xử lý nước cấp, nước thải, chất thải rắn, khí thải và an toàn HSE.'],
            ['id' => null, 'khoa' => 'KTMT', 'code' => 'DQL', 'ten' => 'Quản lý Tài nguyên và Môi trường', 'mo_ta' => 'Mã ngành tuyển sinh: 850101. Quan trắc môi trường, quy hoạch và quản lý bền vững tài nguyên đất, nước, rừng.'],

            // Khoa Ngoại ngữ (2 ngành)
            ['id' => null, 'khoa' => 'NNG', 'code' => 'DNA', 'ten' => 'Ngôn ngữ Anh', 'mo_ta' => 'Mã ngành tuyển sinh: 220201. Tiếng Anh trình độ C1, biên phiên dịch chuyên nghiệp và tiếng Anh thương mại.'],
            ['id' => null, 'khoa' => 'NNG', 'code' => 'DSA', 'ten' => 'Sư phạm Tiếng Anh', 'mo_ta' => 'Mã ngành tuyển sinh: 140238. Nền tảng ngôn ngữ và phương pháp giảng dạy tiếng Anh chuẩn đầu ra OBE.'],

            // Khoa Du lịch và Văn hóa – Nghệ thuật (1 ngành)
            ['id' => null, 'khoa' => 'DLVH', 'code' => 'DVN', 'ten' => 'Việt Nam học', 'mo_ta' => 'Mã ngành tuyển sinh: 310630. Chuyên ngành Hướng dẫn du lịch và Quản trị nhà hàng khách sạn.'],
        ];

        $ids = [];
        foreach ($majors as $m) {
            $maKhoa = $facultyIds[$m['khoa']];
            if ($m['id'] !== null && DB::table('chuyen_nganh')->where('ma_chuyen_nganh', $m['id'])->exists()) {
                DB::table('chuyen_nganh')->where('ma_chuyen_nganh', $m['id'])->update([
                    'ma_khoa'          => $maKhoa,
                    'ky_hieu_nganh'    => $m['code'],
                    'ten_chuyen_nganh' => $m['ten'],
                    'mo_ta'            => $m['mo_ta'],
                    'ngay_xoa_tam'     => null,
                    'updated_at'       => $now,
                ]);
                $ids[$m['code']] = $m['id'];
            } else {
                $existing = DB::table('chuyen_nganh')->where('ky_hieu_nganh', $m['code'])->first();
                if ($existing) {
                    DB::table('chuyen_nganh')->where('ma_chuyen_nganh', $existing->ma_chuyen_nganh)->update([
                        'ma_khoa'          => $maKhoa,
                        'ten_chuyen_nganh' => $m['ten'],
                        'mo_ta'            => $m['mo_ta'],
                        'ngay_xoa_tam'     => null,
                        'updated_at'       => $now,
                    ]);
                    $ids[$m['code']] = $existing->ma_chuyen_nganh;
                } else {
                    $ids[$m['code']] = DB::table('chuyen_nganh')->insertGetId([
                        'ma_khoa'          => $maKhoa,
                        'ky_hieu_nganh'    => $m['code'],
                        'ten_chuyen_nganh' => $m['ten'],
                        'mo_ta'            => $m['mo_ta'],
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }
        }

        return $ids;
    }

    private function seedCoursesAndMappings(array $facultyIds, array $majorIds, $now): array
    {
        $courses = [
            ['code' => 'COS305', 'khoa' => 'CNTT', 'ten' => 'Trí tuệ nhân tạo và Học máy', 'tc' => 3, 'majors' => ['DTH', 'DPM', 'DKD'], 'mo_ta' => 'Tìm kiếm heuristic, biểu diễn tri thức, học có giám sát và mạng nơ-ron căn bản.'],
            ['code' => 'SWE302', 'khoa' => 'CNTT', 'ten' => 'Kiểm thử và Đảm bảo chất lượng phần mềm', 'tc' => 3, 'majors' => ['DPM', 'DTH'], 'mo_ta' => 'Kiểm thử hộp đen, hộp trắng, tự động hóa kiểm thử và quy trình QA/QC.'],
            ['code' => 'BUS201', 'khoa' => 'KT',   'ten' => 'Quản trị học đại cương', 'tc' => 3, 'majors' => ['DQK', 'DKQ', 'DMK', 'DTM'], 'mo_ta' => 'Chức năng hoạch định, tổ chức, lãnh đạo và kiểm soát trong doanh nghiệp hiện đại.'],
            ['code' => 'ACC202', 'khoa' => 'KT',   'ten' => 'Nguyên lý Kế toán', 'tc' => 3, 'majors' => ['DKT', 'DTN', 'DQK'], 'mo_ta' => 'Hệ thống tài khoản kế toán, hạch toán nghiệp vụ kinh tế và lập báo cáo tài chính.'],
            ['code' => 'MKT301', 'khoa' => 'KT',   'ten' => 'Digital Marketing và Thương mại điện tử', 'tc' => 3, 'majors' => ['DMK', 'DTM', 'DKN'], 'mo_ta' => 'SEO, quảng cáo đa nền tảng, tối ưu chuyển đổi và vận hành sàn thương mại điện tử.'],
            ['code' => 'FIN205', 'khoa' => 'KT',   'ten' => 'Tài chính Doanh nghiệp', 'tc' => 3, 'majors' => ['DTN', 'DKT', 'DQK'], 'mo_ta' => 'Giá trị tiền tệ theo thời gian, thẩm định dự án đầu tư và cấu trúc vốn doanh nghiệp.'],
            ['code' => 'EDU201', 'khoa' => 'SP',   'ten' => 'Tâm lý học Sư phạm và Giáo dục học', 'tc' => 3, 'majors' => ['DMN', 'DGT', 'DTO', 'DNV', 'DSA'], 'mo_ta' => 'Đặc điểm tâm lý lứa tuổi học sinh và phương pháp tổ chức hoạt động dạy học tích cực.'],
            ['code' => 'DAT201', 'khoa' => 'SP',   'ten' => 'Khai phá dữ liệu và Thống kê ứng dụng', 'tc' => 3, 'majors' => ['DKD', 'DTO', 'DTH'], 'mo_ta' => 'Phân tích dữ liệu lớn với Python/R, phân cụm, luật kết hợp và trực quan hóa dữ liệu.'],
            ['code' => 'MAT204', 'khoa' => 'SP',   'ten' => 'Đại số tuyến tính và Giải tích nâng cao', 'tc' => 4, 'majors' => ['DTO', 'DKD', 'DVL'], 'mo_ta' => 'Không gian véc-tơ, trị riêng, phép biến đổi tuyến tính và chuỗi hàm số.'],
            ['code' => 'AGR203', 'khoa' => 'NN',   'ten' => 'Quản lý dịch hại tổng hợp (IPM)', 'tc' => 3, 'majors' => ['DBV', 'DCT', 'DNN'], 'mo_ta' => 'Nguyên lý phòng trừ sinh học, dự báo sâu bệnh hại cây trồng và sử dụng thuốc an toàn.'],
            ['code' => 'FST301', 'khoa' => 'NN',   'ten' => 'Quản lý chất lượng thực phẩm HACCP & ISO 22000', 'tc' => 3, 'majors' => ['DAT', 'DTP', 'DST'], 'mo_ta' => 'Xây dựng hệ thống phân tích mối nguy, kiểm soát điểm tới hạn và đánh giá an toàn thực phẩm.'],
            ['code' => 'VET302', 'khoa' => 'NN',   'ten' => 'Bệnh lý học và Chẩn đoán Thú y', 'tc' => 4, 'majors' => ['DTY', 'DCN'], 'mo_ta' => 'Cơ chế sinh bệnh, chẩn đoán lâm sàng, xét nghiệm và phác đồ điều trị trên vật nuôi.'],
            ['code' => 'LAW101', 'khoa' => 'LHCT', 'ten' => 'Pháp luật đại cương', 'tc' => 2, 'majors' => ['DLU', 'DCH', 'DQK', 'DTH'], 'mo_ta' => 'Những vấn đề cơ bản về nhà nước, hệ thống pháp luật Việt Nam và pháp luật phòng chống tham nhũng.'],
            ['code' => 'LAW305', 'khoa' => 'LHCT', 'ten' => 'Luật Dân sự và Hợp đồng thương mại', 'tc' => 3, 'majors' => ['DLU', 'DKQ'], 'mo_ta' => 'Chủ thể quan hệ dân sự, giao dịch dân sự, quyền sở hữu và kỹ năng soạn thảo hợp đồng.'],
            ['code' => 'ENV202', 'khoa' => 'KTMT', 'ten' => 'Công nghệ xử lý nước thải và khí thải', 'tc' => 3, 'majors' => ['DMT', 'DQL', 'DHC'], 'mo_ta' => 'Tính toán thiết kế bể xử lý sinh học, hóa lý và hệ thống hấp phụ khí thải công nghiệp.'],
            ['code' => 'ENG301', 'khoa' => 'NNG',  'ten' => 'Biên phiên dịch Tiếng Anh chuyên ngành', 'tc' => 3, 'majors' => ['DNA', 'DSA', 'DVN'], 'mo_ta' => 'Kỹ thuật dịch thuật văn bản kinh tế – pháp lý và phiên dịch nối tiếp chuyên nghiệp.'],
            ['code' => 'TOU201', 'khoa' => 'DLVH', 'ten' => 'Nghiệp vụ hướng dẫn và điều hành Tour', 'tc' => 3, 'majors' => ['DVN', 'DKQ'], 'mo_ta' => 'Thiết kế chương trình du lịch, thuyết minh tuyến điểm ĐBSCL và xử lý tình huống đoàn khách.'],
        ];

        $ids = [];
        foreach (DB::table('mon_hoc')->get() as $existingCourse) {
            $ids[$existingCourse->ma_hoc_phan] = $existingCourse->ma_mon_hoc;
        }

        foreach ($courses as $c) {
            if (! isset($ids[$c['code']])) {
                $ids[$c['code']] = DB::table('mon_hoc')->insertGetId([
                    'ma_khoa'      => $facultyIds[$c['khoa']],
                    'ma_hoc_phan'  => $c['code'],
                    'ten_mon_hoc'  => $c['ten'],
                    'so_tin_chi'   => $c['tc'],
                    'mo_ta'        => $c['mo_ta'],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            $courseId = $ids[$c['code']];
            foreach ($c['majors'] as $majorCode) {
                if (isset($majorIds[$majorCode])) {
                    DB::table('mon_hoc_chuyen_nganh')->updateOrInsert(
                        [
                            'ma_mon_hoc'      => $courseId,
                            'ma_chuyen_nganh' => $majorIds[$majorCode],
                        ],
                        [
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }

        return $ids;
    }

    private function seedUsersAndRawStudents(array $facultyIds, $now): array
    {
        $sampleRaw     = DB::table('danh_sach_sinh_vien_raw')->first();
        $isRawHashed   = $sampleRaw ? str_starts_with((string) $sampleRaw->mat_khau_mac_dinh, '$2') : true;
        $rawDefaultPwd = $isRawHashed ? Hash::make('Agu@123456') : 'Agu@123456';
        $sharedPwdHash = Hash::make('Password@123456');

        // A. 10 SINH VIÊN CHƯA KÍCH HOẠT / CHƯA ĐỔI MẬT KHẨU
        $unactivatedStudents = [
            ['mssv' => 'DTH225101', 'ho_ten' => 'Nguyễn Minh Khang',     'khoa' => 'CNTT'],
            ['mssv' => 'DPM225102', 'ho_ten' => 'Trần Thị Bích Ngọc',    'khoa' => 'CNTT'],
            ['mssv' => 'DQK225103', 'ho_ten' => 'Lê Hoàng Phúc',         'khoa' => 'KT'],
            ['mssv' => 'DKT225104', 'ho_ten' => 'Phạm Ngọc Quỳnh Như',   'khoa' => 'KT'],
            ['mssv' => 'DTO225105', 'ho_ten' => 'Võ Thành Đạt',          'khoa' => 'SP'],
            ['mssv' => 'DTS225106', 'ho_ten' => 'Huỳnh Gia Bảo',         'khoa' => 'NN'],
            ['mssv' => 'DTP225107', 'ho_ten' => 'Đặng Thị Thanh Trúc',   'khoa' => 'NN'],
            ['mssv' => 'DLU225108', 'ho_ten' => 'Bùi Quốc Huy',          'khoa' => 'LHCT'],
            ['mssv' => 'DMT225109', 'ho_ten' => 'Ngô Thị Mỹ Duyên',      'khoa' => 'KTMT'],
            ['mssv' => 'DNA225110', 'ho_ten' => 'Đỗ Tuấn Kiệt',          'khoa' => 'NNG'],
        ];

        foreach ($unactivatedStudents as $sv) {
            $email = strtolower($sv['mssv']) . '@student.agu.edu.vn';
            DB::table('danh_sach_sinh_vien_raw')->updateOrInsert(
                ['mssv' => $sv['mssv']],
                [
                    'ho_ten'            => $sv['ho_ten'],
                    'email_sv'          => $email,
                    'mat_khau_mac_dinh' => $rawDefaultPwd,
                    'ma_khoa'           => $facultyIds[$sv['khoa']],
                    'da_kich_hoat'      => 0,
                    'kich_hoat_luc'     => null,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]
            );
        }

        // B. 10 SINH VIÊN ĐÃ KÍCH HOẠT & ĐÃ ĐỔI MẬT KHẨU ("Password@123456")
        $activeStudents = [
            ['mssv' => 'DTH215201', 'ho_ten' => 'Trương Hoàng Nam',    'khoa' => 'CNTT', 'diem' => 350, 'uy_tin' => 120, 'vi_pham' => 0],
            ['mssv' => 'DPM215202', 'ho_ten' => 'Lý Thị Thu Thảo',     'khoa' => 'CNTT', 'diem' => 280, 'uy_tin' => 95,  'vi_pham' => 0],
            ['mssv' => 'DQK215203', 'ho_ten' => 'Phan Văn Toàn',       'khoa' => 'KT',   'diem' => 220, 'uy_tin' => 70,  'vi_pham' => 0],
            ['mssv' => 'DMK215204', 'ho_ten' => 'Dương Ngọc Hân',      'khoa' => 'KT',   'diem' => 190, 'uy_tin' => 60,  'vi_pham' => 0],
            ['mssv' => 'DKD215205', 'ho_ten' => 'Trịnh Minh Quân',     'khoa' => 'SP',   'diem' => 310, 'uy_tin' => 110, 'vi_pham' => 0],
            ['mssv' => 'DHH215206', 'ho_ten' => 'Lâm Thị Kim Ngân',    'khoa' => 'SP',   'diem' => 160, 'uy_tin' => 45,  'vi_pham' => 0],
            ['mssv' => 'DTP215207', 'ho_ten' => 'Mai Tấn Phát',        'khoa' => 'NN',   'diem' => 240, 'uy_tin' => 80,  'vi_pham' => 0],
            ['mssv' => 'DLU215208', 'ho_ten' => 'Châu Thị Hồng Nhung', 'khoa' => 'LHCT', 'diem' => 200, 'uy_tin' => 65,  'vi_pham' => 0],
            ['mssv' => 'DQL215209', 'ho_ten' => 'Tạ Quang Vinh',       'khoa' => 'KTMT', 'diem' => 150, 'uy_tin' => 40,  'vi_pham' => 0],
            ['mssv' => 'DVN215210', 'ho_ten' => 'Hồ Thị Yến Nhi',      'khoa' => 'DLVH', 'diem' => 175, 'uy_tin' => 50,  'vi_pham' => 1],
        ];

        $warnDefault = $this->pickEnum('nguoi_dung', 'muc_canh_bao', ['KHONG_CO', 'BINH_THUONG', 'NONE'], 'KHONG_CO');
        $warnLevel1  = $this->pickEnum('nguoi_dung', 'muc_canh_bao', ['CANH_CAO', 'CANH_BAO_1', 'MUC_1', 'WARNING'], $warnDefault);

        $superAdminId = DB::table('nguoi_dung')->where('cap_quan_tri', 'TOI_CAO')->value('ma_nguoi_dung');
        if (! $superAdminId) {
            $superAdminId = $this->upsertUser([
                'ma_khoa'            => null,
                'ho_ten'             => 'Quản trị viên Hệ thống',
                'email'              => 'admin@agu.edu.vn',
                'mssv'               => null,
                'mat_khau'           => Hash::make('Admin@123456'),
                'vai_tro'            => 'QUAN_TRI_VIEN',
                'cap_quan_tri'       => 'TOI_CAO',
                'trang_thai'         => 'DANG_HOAT_DONG',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => 0,
                'muc_canh_bao'       => $warnDefault,
                'diem_uy_tin'        => 500,
                'xac_thuc_email_luc' => $now->copy()->subDays(30),
                'nam_tot_nghiep'     => null,
            ], $now);
            $this->upsertWallet($superAdminId, 1000, 0, $now);
        }

        $userMap = [
            'super_admin' => $superAdminId,
            'students'    => [],
            'mods'        => [],
            'admins'      => [],
            'alumni_ok'   => [],
            'alumni_wait' => [],
        ];

        foreach ($activeStudents as $sv) {
            $email = strtolower($sv['mssv']) . '@student.agu.edu.vn';
            DB::table('danh_sach_sinh_vien_raw')->updateOrInsert(
                ['mssv' => $sv['mssv']],
                [
                    'ho_ten'            => $sv['ho_ten'],
                    'email_sv'          => $email,
                    'mat_khau_mac_dinh' => $rawDefaultPwd,
                    'ma_khoa'           => $facultyIds[$sv['khoa']],
                    'da_kich_hoat'      => 1,
                    'kich_hoat_luc'     => $now->copy()->subDays(15),
                    'created_at'        => $now->copy()->subDays(20),
                    'updated_at'        => $now->copy()->subDays(15),
                ]
            );

            $uid = $this->upsertUser([
                'ma_khoa'            => $facultyIds[$sv['khoa']],
                'ho_ten'             => $sv['ho_ten'],
                'email'              => $email,
                'mssv'               => $sv['mssv'],
                'mat_khau'           => $sharedPwdHash,
                'vai_tro'            => 'SINH_VIEN',
                'cap_quan_tri'       => null,
                'trang_thai'         => 'DANG_HOAT_DONG',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => $sv['vi_pham'],
                'muc_canh_bao'       => $sv['vi_pham'] > 0 ? $warnLevel1 : $warnDefault,
                'diem_uy_tin'        => $sv['uy_tin'],
                'xac_thuc_email_luc' => $now->copy()->subDays(15),
                'nam_tot_nghiep'     => null,
            ], $now);

            $this->upsertWallet($uid, $sv['diem'], 0, $now);
            $userMap['students'][$sv['mssv']] = $uid;
        }

        // C. 5 KIỂM DUYỆT VIÊN ("Password@123456")
        $moderators = [
            ['email' => 'mod.cntt@agu.edu.vn',       'ho_ten' => 'ThS. Nguyễn Văn Hùng',   'khoa' => 'CNTT'],
            ['email' => 'mod.kinhte@agu.edu.vn',     'ho_ten' => 'ThS. Trần Thị Lan Anh',  'khoa' => 'KT'],
            ['email' => 'mod.supham@agu.edu.vn',     'ho_ten' => 'ThS. Lê Quốc Bảo',       'khoa' => 'SP'],
            ['email' => 'mod.nongnghiep@agu.edu.vn', 'ho_ten' => 'ThS. Phạm Minh Tuấn',    'khoa' => 'NN'],
            ['email' => 'mod.luat@agu.edu.vn',       'ho_ten' => 'ThS. Võ Thị Thanh Tâm',  'khoa' => 'LHCT'],
        ];

        foreach ($moderators as $m) {
            $uid = $this->upsertUser([
                'ma_khoa'            => $facultyIds[$m['khoa']],
                'ho_ten'             => $m['ho_ten'],
                'email'              => $m['email'],
                'mssv'               => null,
                'mat_khau'           => $sharedPwdHash,
                'vai_tro'            => 'KIEM_DUYET_VIEN',
                'cap_quan_tri'       => null,
                'trang_thai'         => 'DANG_HOAT_DONG',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => 0,
                'muc_canh_bao'       => $warnDefault,
                'diem_uy_tin'        => 200,
                'xac_thuc_email_luc' => $now->copy()->subDays(30),
                'nam_tot_nghiep'     => null,
            ], $now);
            $this->upsertWallet($uid, 300, 0, $now);
            $userMap['mods'][] = $uid;
        }

        // D. 5 QUẢN TRỊ VIÊN THƯỜNG ("Password@123456", cap_quan_tri = 'THUONG')
        $regularAdminCap = $this->pickEnum('nguoi_dung', 'cap_quan_tri', ['THUONG', 'QUAN_TRI_THUONG', 'ADMIN'], 'THUONG');
        $admins = [
            ['email' => 'admin.hethong@agu.edu.vn',   'ho_ten' => 'Nguyễn Hữu Trí',    'khoa' => 'CNTT'],
            ['email' => 'admin.daotao@agu.edu.vn',    'ho_ten' => 'Trần Ngọc Mai',     'khoa' => 'KT'],
            ['email' => 'admin.congtacsv@agu.edu.vn', 'ho_ten' => 'Lê Văn Sơn',        'khoa' => 'SP'],
            ['email' => 'admin.hoclieu@agu.edu.vn',   'ho_ten' => 'Phạm Thị Thu Hà',   'khoa' => 'NN'],
            ['email' => 'admin.kiemduyet@agu.edu.vn', 'ho_ten' => 'Đặng Hoàng Long',   'khoa' => 'LHCT'],
        ];

        foreach ($admins as $a) {
            $uid = $this->upsertUser([
                'ma_khoa'            => $facultyIds[$a['khoa']],
                'ho_ten'             => $a['ho_ten'],
                'email'              => $a['email'],
                'mssv'               => null,
                'mat_khau'           => $sharedPwdHash,
                'vai_tro'            => 'QUAN_TRI_VIEN',
                'cap_quan_tri'       => $regularAdminCap,
                'trang_thai'         => 'DANG_HOAT_DONG',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => 0,
                'muc_canh_bao'       => $warnDefault,
                'diem_uy_tin'        => 300,
                'xac_thuc_email_luc' => $now->copy()->subDays(30),
                'nam_tot_nghiep'     => null,
            ], $now);
            $this->upsertWallet($uid, 500, 0, $now);
            $userMap['admins'][] = $uid;
        }

        // E. 10 CỰU SINH VIÊN ("Password@123456"): 5 ĐÃ DUYỆT + 5 ĐANG ĐỢI XÁC THỰC
        $alumniApproved = [
            ['mssv' => 'DTH175001', 'email' => 'csv.dth175001@gmail.com', 'ho_ten' => 'Nguyễn Thành Trung',   'khoa' => 'CNTT', 'nam' => 2021],
            ['mssv' => 'DQK185012', 'email' => 'csv.dqk185012@gmail.com', 'ho_ten' => 'Trần Thị Minh Thư',    'khoa' => 'KT',   'nam' => 2022],
            ['mssv' => 'DTO185025', 'email' => 'csv.dto185025@gmail.com', 'ho_ten' => 'Lê Hoàng Giang',       'khoa' => 'SP',   'nam' => 2022],
            ['mssv' => 'DTS195033', 'email' => 'csv.dts195033@gmail.com', 'ho_ten' => 'Phạm Quốc Khánh',      'khoa' => 'NN',   'nam' => 2023],
            ['mssv' => 'DLU195041', 'email' => 'csv.dlu195041@gmail.com', 'ho_ten' => 'Võ Ngọc Phương Uyên',  'khoa' => 'LHCT', 'nam' => 2023],
        ];

        foreach ($alumniApproved as $al) {
            $uid = $this->upsertUser([
                'ma_khoa'            => $facultyIds[$al['khoa']],
                'ho_ten'             => $al['ho_ten'],
                'email'              => $al['email'],
                'mssv'               => $al['mssv'],
                'mat_khau'           => $sharedPwdHash,
                'vai_tro'            => 'CUU_SINH_VIEN',
                'cap_quan_tri'       => null,
                'trang_thai'         => 'DANG_HOAT_DONG',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => 0,
                'muc_canh_bao'       => $warnDefault,
                'diem_uy_tin'        => 140,
                'xac_thuc_email_luc' => $now->copy()->subDays(25),
                'nam_tot_nghiep'     => $al['nam'],
            ], $now);
            $this->upsertWallet($uid, 320, 0, $now);
            $userMap['alumni_ok'][$al['mssv']] = ['id' => $uid, 'info' => $al];
        }

        $alumniPending = [
            ['mssv' => 'DTH205101', 'email' => 'csv.dth205101@gmail.com', 'ho_ten' => 'Đặng Minh Triết',      'khoa' => 'CNTT', 'nam' => 2024, 'ext' => 'png', 'loai' => 'BANG_TOT_NGHIEP'],
            ['mssv' => 'DKT205102', 'email' => 'csv.dkt205102@gmail.com', 'ho_ten' => 'Bùi Thị Cẩm Tú',       'khoa' => 'KT',   'nam' => 2024, 'ext' => 'jpg', 'loai' => 'GIAY_CHUNG_NHAN_TOT_NGHIEP'],
            ['mssv' => 'DSA205103', 'email' => 'csv.dsa205103@gmail.com', 'ho_ten' => 'Ngô Gia Hân',          'khoa' => 'NNG',  'nam' => 2024, 'ext' => 'png', 'loai' => 'THE_SINH_VIEN_CU'],
            ['mssv' => 'DTP205104', 'email' => 'csv.dtp205104@gmail.com', 'ho_ten' => 'Huỳnh Tấn Lộc',        'khoa' => 'NN',   'nam' => 2024, 'ext' => 'jpg', 'loai' => 'BANG_TOT_NGHIEP'],
            ['mssv' => 'DVN205105', 'email' => 'csv.dvn205105@gmail.com', 'ho_ten' => 'Lương Thị Ngọc Ánh',   'khoa' => 'DLVH', 'nam' => 2024, 'ext' => 'png', 'loai' => 'THE_SINH_VIEN_CU'],
        ];

        foreach ($alumniPending as $al) {
            $uid = $this->upsertUser([
                'ma_khoa'            => $facultyIds[$al['khoa']],
                'ho_ten'             => $al['ho_ten'],
                'email'              => $al['email'],
                'mssv'               => $al['mssv'],
                'mat_khau'           => $sharedPwdHash,
                'vai_tro'            => 'CUU_SINH_VIEN',
                'cap_quan_tri'       => null,
                'trang_thai'         => 'CHUA_XAC_THUC',
                'ly_do_khoa'         => null,
                'so_lan_vi_pham'     => 0,
                'muc_canh_bao'       => $warnDefault,
                'diem_uy_tin'        => 0,
                'xac_thuc_email_luc' => null,
                'nam_tot_nghiep'     => $al['nam'],
            ], $now);
            $userMap['alumni_wait'][$al['mssv']] = ['id' => $uid, 'info' => $al];
        }

        return $userMap;
    }

    private function upsertUser(array $data, $now): int
    {
        $existing = DB::table('nguoi_dung')->where('email', $data['email'])->first();
        if ($existing) {
            DB::table('nguoi_dung')->where('ma_nguoi_dung', $existing->ma_nguoi_dung)->update(array_merge($data, [
                'ngay_xoa_tam' => null,
                'updated_at'   => $now,
            ]));
            return $existing->ma_nguoi_dung;
        }

        return DB::table('nguoi_dung')->insertGetId(array_merge($data, [
            'created_at' => $now->copy()->subDays(10),
            'updated_at' => $now,
        ]));
    }

    private function upsertWallet(int $userId, int $available, int $held, $now): int
    {
        $existing = DB::table('vi_diem')->where('ma_nguoi_dung', $userId)->first();
        if ($existing) {
            return $existing->ma_vi;
        }

        return DB::table('vi_diem')->insertGetId([
            'ma_nguoi_dung' => $userId,
            'diem_kha_dung' => $available,
            'diem_tam_giu'  => $held,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    private function seedKycRequests(array $users, $now): void
    {
        $reviewerId = $users['mods'][0] ?? $users['super_admin'];

        foreach ($users['alumni_ok'] as $mssv => $entry) {
            $uid  = $entry['id'];
            $info = $entry['info'];
            $ext  = ($uid % 2 === 0) ? 'jpg' : 'png';
            $relPath = "private/kyc/kyc_baocao_" . strtolower($mssv) . "_approved.{$ext}";
            $absPath = storage_path("app/private/{$relPath}");

            $this->generateRealKycImage($absPath, $ext, $info['ho_ten'], $mssv, (string) $info['nam'], 'BANG TOT NGHIEP DAI HOC AGU');

            if (! DB::table('yeu_cau_xac_thuc')->where('ma_nguoi_dung', $uid)->exists()) {
                DB::table('yeu_cau_xac_thuc')->insert([
                    'ma_nguoi_dung'        => $uid,
                    'loai_xac_thuc'        => 'CUU_SINH_VIEN',
                    'mssv'                 => $mssv,
                    'nam_tot_nghiep'       => $info['nam'],
                    'duong_dan_minh_chung' => $relPath,
                    'loai_tep'             => $ext === 'jpg' ? 'image/jpeg' : 'image/png',
                    'loai_minh_chung'      => $this->pickEnum('yeu_cau_xac_thuc', 'loai_minh_chung', ['BANG_TOT_NGHIEP'], 'BANG_TOT_NGHIEP'),
                    'trang_thai'           => 'DA_DUYET',
                    'nguoi_duyet'          => $reviewerId,
                    'thoi_gian_duyet'      => $now->copy()->subDays(20),
                    'ly_do_tu_choi'        => null,
                    'created_at'           => $now->copy()->subDays(21),
                    'updated_at'           => $now->copy()->subDays(20),
                ]);
            }
        }

        foreach ($users['alumni_wait'] as $mssv => $entry) {
            $uid  = $entry['id'];
            $info = $entry['info'];
            $ext  = $info['ext'];
            $relPath = "private/kyc/kyc_baocao_" . strtolower($mssv) . "_pending.{$ext}";
            $absPath = storage_path("app/private/{$relPath}");

            $this->generateRealKycImage($absPath, $ext, $info['ho_ten'], $mssv, (string) $info['nam'], $info['loai']);

            if (! DB::table('yeu_cau_xac_thuc')->where('ma_nguoi_dung', $uid)->exists()) {
                $loaiMc = $this->pickEnum(
                    'yeu_cau_xac_thuc',
                    'loai_minh_chung',
                    [$info['loai'], 'GIAY_CHUNG_NHAN', 'THE_SINH_VIEN', 'BANG_TOT_NGHIEP'],
                    'BANG_TOT_NGHIEP'
                );

                DB::table('yeu_cau_xac_thuc')->insert([
                    'ma_nguoi_dung'        => $uid,
                    'loai_xac_thuc'        => 'CUU_SINH_VIEN',
                    'mssv'                 => $mssv,
                    'nam_tot_nghiep'       => $info['nam'],
                    'duong_dan_minh_chung' => $relPath,
                    'loai_tep'             => $ext === 'jpg' ? 'image/jpeg' : 'image/png',
                    'loai_minh_chung'      => $loaiMc,
                    'trang_thai'           => 'CHO_DUYET',
                    'nguoi_duyet'          => null,
                    'thoi_gian_duyet'      => null,
                    'ly_do_tu_choi'        => null,
                    'created_at'           => $now->copy()->subHours(5),
                    'updated_at'           => $now->copy()->subHours(5),
                ]);
            }
        }
    }

    private function seedDocumentsAndInteractions(array $courseIds, array $users, $now): array
    {
        $svNam    = $users['students']['DTH215201'];
        $svThao   = $users['students']['DPM215202'];
        $svToan   = $users['students']['DQK215203'];
        $svQuan   = $users['students']['DKD215205'];
        $svPhat   = $users['students']['DTP215207'];
        $svNhung  = $users['students']['DLU215208'];
        $svNhi    = $users['students']['DVN215210'];
        $csvTrung = $users['alumni_ok']['DTH175001']['id'];

        $catBaiGiang = $this->pickEnum('tai_lieu', 'phan_loai', ['BAI_GIANG'], 'BAI_GIANG');
        $catDeThi    = $this->pickEnum('tai_lieu', 'phan_loai', ['DE_THI'], 'DE_THI');
        $catBaiTap   = $this->pickEnum('tai_lieu', 'phan_loai', ['BAI_TAP'], 'BAI_TAP');
        $catDoAn     = $this->pickEnum('tai_lieu', 'phan_loai', ['DO_AN'], 'DO_AN');

        $stApproved  = $this->pickEnum('tai_lieu', 'trang_thai', ['DA_DUYET'], 'DA_DUYET');
        $stPending   = $this->pickEnum('tai_lieu', 'trang_thai', ['CHO_DUYET'], $stApproved);
        $stTempHide  = $this->pickEnum('tai_lieu', 'trang_thai', ['TAM_AN_KIEM_TRA', 'TAM_AN', 'CHO_DUYET'], $stApproved);
        $nguonTacGia = $this->pickEnum('tai_lieu', 'nguon_xoa', ['TAC_GIA', 'NGUOI_DANG', 'QUAN_TRI_VIEN'], 'TAC_GIA');
        /** @var DocumentDeduplicationEvaluator $dedupEvaluator */
        $dedupEvaluator = app(DocumentDeduplicationEvaluator::class);

        $docSpecs = [
            [
                'key'        => 'new_deletable',
                'course'     => 'COS305',
                'uploader'   => $svNam,
                'title'      => 'Tóm tắt giải thuật tìm kiếm A* và Minimax - Học kỳ 1 (2026)',
                'desc'       => 'Tài liệu tổng hợp sơ đồ tư duy và ví dụ giải tay thuật toán tìm kiếm có thông tin môn Trí tuệ nhân tạo.',
                'type'       => 'pdf',
                'cat'        => $catBaiGiang,
                'version'    => '1.0',
                'downloads'  => 0,
                'likes'      => 1,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subHours(2),
                'lines'      => [
                    'TRUONG DAI HOC AN GIANG - KHOA CONG NGHE THONG TIN',
                    'HOC PHAN: TRI TUE NHAN TAO VA HOC MAY (COS305)',
                    'Chuong 2: Giai thuat tim kiem co thong tin (Heuristic Search)',
                    '1. Ham danh gia f(n) = g(n) + h(n) trong giai thuat A*.',
                    '2. Dieu kien chap nhan duoc (Admissible) va tinh nhat quan (Consistent).',
                    '3. Giai thuat Minimax va cat tia Alpha-Beta trong tro choi doi khang.',
                ],
            ],
            [
                'key'        => 'community_owned',
                'course'     => 'COS305',
                'uploader'   => $svThao,
                'title'      => 'Ngân hàng 120 câu hỏi trắc nghiệm ôn thi cuối kỳ Trí tuệ nhân tạo',
                'desc'       => 'Bộ câu hỏi ôn tập có đáp án chi tiết được cộng đồng sinh viên K21-K22 tải nhiều nhất.',
                'type'       => 'pdf',
                'cat'        => $catDeThi,
                'version'    => '1.0',
                'downloads'  => 18,
                'likes'      => 6,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(12),
                'lines'      => [
                    'NGAN HANG CAU HOI TRAC NGHIEM MON TRI TUE NHAN TAO (COS305)',
                    'Cau 1: Giai thuat tim kiem nao dam bao tim ra duong di ngan nhat khi chi phi canh bang nhau? Dap an: BFS.',
                    'Cau 2: Trong hoc may co giam sat, Overfitting xay ra khi nao? Dap an: Mo hinh khop qua muc du lieu huan luyen.',
                    'Cau 3: Ham kich hoat ReLU duoc dinh nghia nhu the nao? Dap an: f(x) = max(0, x).',
                ],
            ],
            [
                'key'        => 'version_root',
                'course'     => 'SWE302',
                'uploader'   => $csvTrung,
                'title'      => 'Bộ Test Case mẫu chức năng Đăng nhập và Giỏ hàng (Chuẩn IEEE 829)',
                'desc'       => 'Tài liệu hướng dẫn viết Test Plan và Test Case thực hành môn Kiểm thử phần mềm.',
                'type'       => 'pdf',
                'cat'        => $catBaiTap,
                'version'    => '1.0',
                'downloads'  => 11,
                'likes'      => 4,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(9),
                'lines'      => [
                    'TAI LIEU HUONG DAN VIET TEST CASE CHUAN IEEE 829 - MON SWE302',
                    'TC01: Dang nhap thanh cong voi tai khoan va mat khau hop le.',
                    'TC02: Kiem tra thong bao loi khi nhap sai mat khau qua 5 lan.',
                    'TC03: Kiem thu phan vung tuong duong va phan tich gia tri bien.',
                ],
            ],
            [
                'key'        => 'docx_accounting',
                'course'     => 'ACC202',
                'uploader'   => $svToan,
                'title'      => 'Bài tập lớn định khoản kế toán doanh nghiệp thương mại dịch vụ (Word)',
                'desc'       => 'File Word tổng hợp 35 nghiệp vụ phát sinh trong kỳ kèm bảng cân đối kế toán mẫu.',
                'type'       => 'docx',
                'cat'        => $catDoAn,
                'version'    => '1.0',
                'downloads'  => 7,
                'likes'      => 3,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(5),
                'lines'      => [
                    'BÀI TẬP LỚN NGUYÊN LÝ KẾ TOÁN (ACC202) - KHOA KINH TẾ QUẢN TRỊ KINH DOANH AGU',
                    'Nghiệp vụ 1: Rút tiền gửi ngân hàng nhập quỹ tiền mặt 150.000.000 đồng (Nợ TK 111 / Có TK 112).',
                    'Nghiệp vụ 2: Mua hàng hóa nhập kho chưa thanh toán cho nhà cung cấp 80.000.000 đồng, thuế GTGT 10%.',
                    'Nghiệp vụ 3: Xuất kho hàng hóa bán trực tiếp cho khách hàng, ghi nhận doanh thu và giá vốn hàng bán.',
                ],
            ],
            [
                'key'        => 'pdf_datascience',
                'course'     => 'DAT201',
                'uploader'   => $svQuan,
                'title'      => 'Giáo trình thực hành Python Pandas và Scikit-Learn cho Khoa học dữ liệu',
                'desc'       => 'Hướng dẫn tiền xử lý dữ liệu thiếu, chuẩn hóa đặc trưng và huấn luyện mô hình phân lớp.',
                'type'       => 'pdf',
                'cat'        => $catBaiGiang,
                'version'    => '1.0',
                'downloads'  => 14,
                'likes'      => 5,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(7),
                'lines'      => [
                    'GIAO TRINH THUC HANH KHAI PHA DU LIEU VOI PYTHON (DAT201)',
                    '1. Lam sach du lieu voi thu vien Pandas: xu ly gia tri NaN va ngoai lai.',
                    '2. Chia tap du lieu Train/Test theo ty le 80/20 voi train_test_split.',
                    '3. Danh gia mo hinh bang Confusion Matrix, Precision, Recall va F1-Score.',
                ],
            ],
            [
                'key'        => 'simhash_layer2_warning',
                'course'     => 'DAT201',
                'uploader'   => $svThao,
                'title'      => 'Tài liệu thực hành Python Pandas và Scikit-Learn cho Khoa học dữ liệu (Bản tổng hợp)',
                'desc'       => 'Tài liệu có nội dung tương đồng trên 85% với giáo trình gốc trong môn học, minh họa cảnh báo Bức tường 2 (SimHash 64-bit).',
                'type'       => 'pdf',
                'cat'        => $catBaiGiang,
                'version'    => '1.0',
                'downloads'  => 0,
                'likes'      => 0,
                'reports'    => 0,
                'status'     => $stPending,
                'created_at' => $now->copy()->subHours(3),
                'lines'      => [
                    'GIAO TRINH THUC HANH KHAI PHA DU LIEU VOI PYTHON (DAT201)',
                    '1. Lam sach du lieu voi thu vien Pandas: xu ly gia tri NaN va ngoai lai.',
                    '2. Chia tap du lieu Train/Test theo ty le 80/20 voi train_test_split.',
                    '3. Danh gia mo hinh bang Confusion Matrix, Precision, Recall, F1-Score K22.',
                ],
            ],
            [
                'key'        => 'pdf_haccp',
                'course'     => 'FST301',
                'uploader'   => $svPhat,
                'title'      => 'Quy trình xây dựng kế hoạch HACCP trong chế biến cá tra xuất khẩu ĐBSCL',
                'desc'       => 'Đồ án môn Quản lý chất lượng thực phẩm phân tích 7 nguyên tắc HACCP thực tế.',
                'type'       => 'pdf',
                'cat'        => $catDoAn,
                'version'    => '1.0',
                'downloads'  => 9,
                'likes'      => 3,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(4),
                'lines'      => [
                    'DO AN MON QUAN LY CHAT LUONG THUC PHAM (FST301)',
                    'De tai: Ap dung he thong HACCP tai nha may che bien thuy san dong lanh An Giang.',
                    'CCP1: Cong doan tiep nhan nguyen lieu - kiem soat du luong khang sinh.',
                    'CCP2: Cong doan cap dong nhanh IQF - nhiet do tam san pham dat -18 do C.',
                ],
            ],
            [
                'key'        => 'pdf_law',
                'course'     => 'LAW305',
                'uploader'   => $svNhung,
                'title'      => 'Tổng hợp án lệ và tình huống tranh chấp Hợp đồng dân sự thường gặp',
                'desc'       => 'Phân tích điều kiện có hiệu lực của giao dịch dân sự theo Bộ luật Dân sự 2015.',
                'type'       => 'pdf',
                'cat'        => $catDeThi,
                'version'    => '1.0',
                'downloads'  => 6,
                'likes'      => 2,
                'reports'    => 0,
                'status'     => $stApproved,
                'created_at' => $now->copy()->subDays(3),
                'lines'      => [
                    'TONG HOP TINH HUONG PHAP LUAT DAN SU VA HOP DONG (LAW305)',
                    'Tinh huong 1: Giao dich dan su vo hieu do vi pham dieu cam cua luat.',
                    'Tinh huong 2: Trach nhiem boi thuong thiet hai ngoai hop dong.',
                ],
            ],
            [
                'key'        => 'invalid_reported',
                'course'     => 'TOU201',
                'uploader'   => $svNhi,
                'title'      => 'Đề thi cuối kỳ môn Nghiệp vụ hướng dẫn du lịch (File lỗi sai định dạng)',
                'desc'       => 'Tài liệu bị sinh viên báo cáo vì nạp nhầm tệp văn bản thô không đúng nội dung học phần.',
                'type'       => 'txt',
                'cat'        => $catDeThi,
                'version'    => '1.0',
                'downloads'  => 2,
                'likes'      => 0,
                'reports'    => 3,
                'status'     => $stTempHide,
                'ly_do_tt'   => 'Tự động tạm ẩn do nhận được 3 báo cáo vi phạm sai định dạng / sai nội dung môn học.',
                'created_at' => $now->copy()->subDays(2),
                'lines'      => [
                    'FILE TEST SAI DINH DANG (TXT) - NOI DUNG QUANG CAO KHONG LIEN QUAN DEN MON HOC TOU201.',
                ],
            ],
            [
                'key'        => 'soft_deleted_trash',
                'course'     => 'ENV202',
                'uploader'   => $svNam,
                'title'      => 'Bản nháp tính toán bể Aerotank xử lý nước thải sinh hoạt (Đã xóa mềm)',
                'desc'       => 'Tài liệu nằm trong thùng rác bảo lưu 60 ngày để kiểm thử chức năng khôi phục của Admin.',
                'type'       => 'pdf',
                'cat'        => $catBaiTap,
                'version'    => '1.0',
                'downloads'  => 1,
                'likes'      => 0,
                'reports'    => 0,
                'status'     => $stApproved,
                'deleted_at' => $now->copy()->subDays(3),
                'created_at' => $now->copy()->subDays(8),
                'lines'      => [
                    'TINH TOAN THIET KE BE XU LY SINH HOC AEROTANK (MON ENV202)',
                    'Thong so dau vao: Luu luong Q = 500 m3/ngay dem, BOD5 = 250 mg/L.',
                ],
            ],
        ];

        $createdDocs = [];
        foreach ($docSpecs as $spec) {
            $existing = DB::table('tai_lieu')->where('tieu_de', $spec['title'])->first();
            if ($existing) {
                $createdDocs[$spec['key']] = $existing->ma_tai_lieu;
                continue;
            }

            $fileName = 'doc_baocao_' . $spec['key'] . '_' . substr(md5($spec['title']), 0, 8) . '.' . $spec['type'];
            $relPath  = "documents/{$fileName}";
            $absPath  = storage_path("app/private/{$relPath}");

            if ($spec['type'] === 'pdf') {
                $this->createRealPdfFile($absPath, $spec['title'], $spec['lines']);
            } elseif ($spec['type'] === 'docx') {
                $this->createRealDocxFile($absPath, $spec['title'], $spec['lines']);
            } else {
                File::put($absPath, implode("\n", $spec['lines']));
            }

            $sha256     = hash_file('sha256', $absPath);
            $sizeKb     = max(1, (int) ceil(filesize($absPath) / 1024));
            $courseId   = (int) $courseIds[$spec['course']];
            $evalResult = $dedupEvaluator->evaluateFileSimilarity(
                maMonHoc: $courseId,
                filePath: $absPath,
                extension: $spec['type']
            );
            $simHash    = $evalResult['sim_hash'];

            $statusReason = $spec['ly_do_tt'] ?? null;
            if ($statusReason === null && $evalResult['has_high_similarity'] && $evalResult['matched_document']) {
                $matched = $evalResult['matched_document'];
                $percent = round($evalResult['highest_similarity'] * 100, 1);
                $statusReason = "Cảnh báo Lớp 2: Tương đồng {$percent}% với tài liệu #{$matched->ma_tai_lieu} ({$matched->tieu_de})";
            }

            $docId = DB::table('tai_lieu')->insertGetId([
                'ma_tai_lieu_goc'     => null,
                'ma_mon_hoc'          => $courseId,
                'ma_nguoi_dang'       => $spec['uploader'],
                'tieu_de'             => $spec['title'],
                'mo_ta'               => $spec['desc'],
                'duong_dan_tep'       => $relPath,
                'dinh_dang_tep'       => $spec['type'],
                'dung_luong_kb'       => $sizeKb,
                'ma_bam_file'         => $sha256,
                'chu_ky_noi_dung'     => $simHash,
                'phan_loai'           => $spec['cat'],
                'phien_ban'           => $spec['version'],
                'luot_tai'            => $spec['downloads'],
                'luot_thich'          => $spec['likes'],
                'so_bao_cao_hop_le'   => $spec['reports'],
                'trang_thai'          => $spec['status'],
                'ly_do_trang_thai'    => $statusReason,
                'tu_dong_chuyen_luc'  => null,
                'created_at'          => $spec['created_at'],
                'updated_at'          => $spec['created_at'],
                'ngay_xoa_tam'        => $spec['deleted_at'] ?? null,
                'ma_nguoi_xoa'        => isset($spec['deleted_at']) ? $spec['uploader'] : null,
                'ly_do_xoa'           => isset($spec['deleted_at']) ? 'Người đăng xóa nhầm bản nháp cũ' : null,
                'nguon_xoa'           => isset($spec['deleted_at']) ? $nguonTacGia : null,
                'han_luu_thung_rac'   => isset($spec['deleted_at']) ? $now->copy()->addDays(57) : null,
            ]);

            $createdDocs[$spec['key']] = $docId;
        }

        // Phiên bản v1.1 nối tiếp từ version_root (v1.0)
        $v11Title = 'Bộ Test Case mẫu chức năng Đăng nhập và Giỏ hàng (Bổ sung API Test v1.1)';
        $existingV11 = DB::table('tai_lieu')->where('tieu_de', $v11Title)->first();
        if ($existingV11) {
            $createdDocs['version_v11'] = $existingV11->ma_tai_lieu;
        } else {
            $v11Rel = 'documents/doc_baocao_version_v11.pdf';
            $v11Abs = storage_path("app/private/{$v11Rel}");
            $v11Lines = [
                'BO TEST CASE MAU CHUC NANG DANG NHAP & GIO HANG - PHIEN BAN 1.1',
                'Cap nhat bo sung 15 test case kiem thu API RESTful va bao mat CSRF/XSS.',
                'TC04: Kiem tra gioi han tan suat dang nhap (Rate Limiting 5 lan/phut).',
            ];
            $this->createRealPdfFile($v11Abs, $v11Title, $v11Lines);
            $v11Eval = $dedupEvaluator->evaluateFileSimilarity(
                maMonHoc: (int) $courseIds['SWE302'],
                filePath: $v11Abs,
                extension: 'pdf',
                excludeDocId: (int) $createdDocs['version_root']
            );

            $createdDocs['version_v11'] = DB::table('tai_lieu')->insertGetId([
                'ma_tai_lieu_goc'   => $createdDocs['version_root'],
                'ma_mon_hoc'        => $courseIds['SWE302'],
                'ma_nguoi_dang'     => $csvTrung,
                'tieu_de'           => $v11Title,
                'mo_ta'             => 'Phiên bản cập nhật v1.1 bổ sung kịch bản kiểm thử API và bảo mật.',
                'duong_dan_tep'     => $v11Rel,
                'dinh_dang_tep'     => 'pdf',
                'dung_luong_kb'     => max(1, (int) ceil(filesize($v11Abs) / 1024)),
                'ma_bam_file'       => hash_file('sha256', $v11Abs),
                'chu_ky_noi_dung'   => $v11Eval['sim_hash'],
                'phan_loai'         => $catBaiTap,
                'phien_ban'         => '1.1',
                'luot_tai'          => 4,
                'luot_thich'        => 2,
                'so_bao_cao_hop_le' => 0,
                'trang_thai'        => $stApproved,
                'created_at'        => $now->copy()->subDays(2),
                'updated_at'        => $now->copy()->subDays(2),
            ]);
        }

        // Bình chọn tài liệu
        $upvotePairs = [
            [$createdDocs['community_owned'], $svNam],
            [$createdDocs['community_owned'], $svToan],
            [$createdDocs['community_owned'], $svQuan],
            [$createdDocs['pdf_datascience'], $svNam],
            [$createdDocs['pdf_datascience'], $svThao],
            [$createdDocs['docx_accounting'], $svQuan],
        ];
        foreach ($upvotePairs as [$docId, $uid]) {
            DB::table('binh_chon_tai_lieu')->updateOrInsert(
                ['ma_tai_lieu' => $docId, 'ma_nguoi_dung' => $uid],
                ['created_at' => $now->copy()->subDays(1), 'updated_at' => $now->copy()->subDays(1)]
            );
        }

        // Yêu cầu gỡ bỏ tài liệu đạt Community Ownership
        if (! DB::table('yeu_cau_go_bo_tai_lieu')->where('ma_tai_lieu', $createdDocs['community_owned'])->exists()) {
            DB::table('yeu_cau_go_bo_tai_lieu')->insert([
                'ma_tai_lieu'      => $createdDocs['community_owned'],
                'ma_nguoi_yeu_cau' => $svThao,
                'ly_do'            => 'Em muốn gỡ bản cũ này để đăng lại bộ ngân hàng câu hỏi mới biên soạn theo đề cương học kỳ mới.',
                'trang_thai'       => $this->pickEnum('yeu_cau_go_bo_tai_lieu', 'trang_thai', ['CHO_XU_LY'], 'CHO_XU_LY'),
                'ma_nguoi_xu_ly'   => null,
                'xu_ly_luc'        => null,
                'ly_do_tu_choi'    => null,
                'created_at'       => $now->copy()->subHours(6),
                'updated_at'       => $now->copy()->subHours(6),
            ]);
        }

        // Lịch sử thùng rác
        if (! DB::table('lich_su_thung_rac')->where('ma_tai_lieu', $createdDocs['soft_deleted_trash'])->exists()) {
            DB::table('lich_su_thung_rac')->insert([
                'ma_tai_lieu'        => $createdDocs['soft_deleted_trash'],
                'ma_nguoi_thuc_hien' => $svNam,
                'hanh_dong'          => $this->pickEnum('lich_su_thung_rac', 'hanh_dong', ['XOA_MEM', 'CHUYEN_THUNG_RAC', 'DELETE'], 'XOA_MEM'),
                'nguon'              => $this->pickEnum('lich_su_thung_rac', 'nguon', ['TAC_GIA', 'NGUOI_DANG', 'QUAN_TRI_VIEN'], 'TAC_GIA'),
                'ly_do'              => 'Người đăng xóa nhầm bản nháp cũ',
                'chi_tiet'           => json_encode(['han_luu_tru_ngay' => 60], JSON_UNESCAPED_UNICODE),
                'created_at'         => $now->copy()->subDays(3),
                'updated_at'         => $now->copy()->subDays(3),
            ]);
        }

        return $createdDocs;
    }

    private function seedReviewsAndBannedWords(array $courseIds, array $users, $now): array
    {
        $adminId = $users['admins'][0] ?? $users['super_admin'];

        $blockLevel = $this->pickEnum('tu_cam', 'muc_do', ['CHAN', 'CAM', 'NGHIEM_TRONG', 'BLOCK'], 'CHAN');
        $warnLevel  = $this->pickEnum('tu_cam', 'muc_do', ['CANH_BAO', 'NHAC_NHO', 'WARN'], 'CANH_BAO');

        $bannedWords = [
            ['tu' => 'lừa đảo',        'norm' => 'lua dao',        'muc' => $blockLevel],
            ['tu' => 'vô học',         'norm' => 'vo hoc',         'muc' => $blockLevel],
            ['tu' => 'ngu dốt',        'norm' => 'ngu dot',        'muc' => $blockLevel],
            ['tu' => 'rác rưởi',       'norm' => 'rac ruoi',       'muc' => $blockLevel],
            ['tu' => 'đồ chó',         'norm' => 'do cho',         'muc' => $blockLevel],
            ['tu' => 'cút xéo',        'norm' => 'cut xeo',        'muc' => $blockLevel],
            ['tu' => 'bán đề thi',     'norm' => 'ban de thi',     'muc' => $blockLevel],
            ['tu' => 'thi hộ',         'norm' => 'thi ho',         'muc' => $blockLevel],
            ['tu' => 'làm thuê đồ án', 'norm' => 'lam thue do an', 'muc' => $blockLevel],
            ['tu' => 'vớ vẩn',         'norm' => 'vo van',         'muc' => $warnLevel],
            ['tu' => 'nhảm nhí',       'norm' => 'nham nhi',       'muc' => $warnLevel],
            ['tu' => 'chán ngắt',      'norm' => 'chan ngat',      'muc' => $warnLevel],
        ];

        foreach ($bannedWords as $bw) {
            DB::table('tu_cam')->updateOrInsert(
                ['tu_khoa_chuan_hoa' => $bw['norm']],
                [
                    'tu_khoa'        => $bw['tu'],
                    'muc_do'         => $bw['muc'],
                    'dang_hoat_dong' => 1,
                    'nguoi_tao'      => $adminId,
                    'created_at'     => $now->copy()->subDays(15),
                    'updated_at'     => $now->copy()->subDays(15),
                ]
            );
        }

        $svNam    = $users['students']['DTH215201'];
        $svThao   = $users['students']['DPM215202'];
        $svToan   = $users['students']['DQK215203'];
        $svQuan   = $users['students']['DKD215205'];
        $svPhat   = $users['students']['DTP215207'];
        $svNhung  = $users['students']['DLU215208'];
        $svNhi    = $users['students']['DVN215210'];
        $csvTrung = $users['alumni_ok']['DTH175001']['id'];

        $revPublished = $this->pickEnum('danh_gia_mon_hoc', 'trang_thai', ['HIEN_THI', 'DA_DUYET', 'CONG_KHAI'], 'HIEN_THI');

        $reviews = [
            [
                'key'    => 'rev_ai_public',
                'course' => 'COS305',
                'user'   => $svNam,
                'term'   => '2025-2',
                'kho'    => 4,
                'thuc'   => 5,
                'kl'     => 4,
                'anon'   => 0,
                'status' => $revPublished,
                'text'   => 'Môn Trí tuệ nhân tạo có lượng kiến thức khá nặng về toán xác suất và giải thuật tìm kiếm, nhưng đồ án thực hành xây dựng mô hình phân loại rất thực tế và bổ ích cho làm khóa luận.',
            ],
            [
                'key'    => 'rev_ai_anon',
                'course' => 'COS305',
                'user'   => $svThao,
                'term'   => '2025-2',
                'kho'    => 4,
                'thuc'   => 4,
                'kl'     => 5,
                'anon'   => 1,
                'status' => $revPublished,
                'text'   => 'Bài tập thực hành hàng tuần khá nhiều nên các bạn cần ôn Python trước khi vào học phần này. Thi cuối kỳ bám sát slide bài giảng và ngân hàng câu hỏi.',
            ],
            [
                'key'    => 'rev_swe_alumni',
                'course' => 'SWE302',
                'user'   => $csvTrung,
                'term'   => '2024-2',
                'kho'    => 3,
                'thuc'   => 5,
                'kl'     => 3,
                'anon'   => 0,
                'status' => $revPublished,
                'text'   => 'Học phần cực kỳ hữu ích khi đi thực tập doanh nghiệp phần mềm. Nắm vững cách viết Test Case và kiểm thử tự động giúp ghi điểm rất lớn khi phỏng vấn.',
            ],
            [
                'key'    => 'rev_acc_public',
                'course' => 'ACC202',
                'user'   => $svToan,
                'term'   => '2025-1',
                'kho'    => 3,
                'thuc'   => 5,
                'kl'     => 4,
                'anon'   => 0,
                'status' => $revPublished,
                'text'   => 'Chỉ cần nắm chắc kết cấu chữ T của các nhóm tài khoản từ chương đầu là các chương sau định khoản rất mượt. Nên làm nhiều bài tập tổng hợp cuối kỳ.',
            ],
            [
                'key'    => 'rev_dat_anon',
                'course' => 'DAT201',
                'user'   => $svQuan,
                'term'   => '2025-2',
                'kho'    => 4,
                'thuc'   => 5,
                'kl'     => 4,
                'anon'   => 1,
                'status' => $revPublished,
                'text'   => 'Được thực hành trên bộ dữ liệu thực tế của ĐBSCL bằng Python rất trực quan. Giảng viên hướng dẫn tận tình phần trực quan hóa và đánh giá mô hình.',
            ],
            [
                'key'    => 'rev_fst_public',
                'course' => 'FST301',
                'user'   => $svPhat,
                'term'   => '2025-2',
                'kho'    => 3,
                'thuc'   => 5,
                'kl'     => 3,
                'anon'   => 0,
                'status' => $revPublished,
                'text'   => 'Môn học sát với quy trình kiểm soát chất lượng tại các nhà máy chế biến thủy sản và nông sản ở An Giang. Đồ án nhóm xây dựng bảng kế hoạch HACCP rất hay.',
            ],
            [
                'key'    => 'rev_law_public',
                'course' => 'LAW305',
                'user'   => $svNhung,
                'term'   => '2025-1',
                'kho'    => 4,
                'thuc'   => 5,
                'kl'     => 4,
                'anon'   => 0,
                'status' => $revPublished,
                'text'   => 'Các buổi thảo luận tình huống án lệ giúp rèn tư duy pháp lý và kỹ năng rà soát điều khoản hợp đồng thương mại rất tốt.',
            ],
            [
                'key'    => 'rev_reported_lecturer',
                'course' => 'TOU201',
                'user'   => $svNhi,
                'term'   => '2025-2',
                'kho'    => 5,
                'thuc'   => 2,
                'kl'     => 5,
                'anon'   => 1,
                'status' => $revPublished,
                'text'   => 'Môn học chấm điểm quá khắt khe, thầy Nguyễn Văn X giảng bài khó hiểu và cho đề thi đánh đố sinh viên.',
            ],
        ];

        $reviewIds = [];
        foreach ($reviews as $r) {
            $courseId = $courseIds[$r['course']];
            $existing = DB::table('danh_gia_mon_hoc')
                ->where('ma_mon_hoc', $courseId)
                ->where('ma_nguoi_dung', $r['user'])
                ->where('hoc_ky', $r['term'])
                ->first();

            if ($existing) {
                $reviewIds[$r['key']] = $existing->ma_danh_gia;
                continue;
            }

            $reviewIds[$r['key']] = DB::table('danh_gia_mon_hoc')->insertGetId([
                'ma_mon_hoc'      => $courseId,
                'ma_nguoi_dung'   => $r['user'],
                'hoc_ky'          => $r['term'],
                'diem_do_kho'     => $r['kho'],
                'diem_thuc_tien'  => $r['thuc'],
                'diem_khoi_luong' => $r['kl'],
                'noi_dung'        => $r['text'],
                'an_danh'         => $r['anon'],
                'trang_thai'      => $r['status'],
                'created_at'      => $now->copy()->subDays(6),
                'updated_at'      => $now->copy()->subDays(6),
            ]);
        }

        $voteType = $this->pickEnum('binh_chon_danh_gia', 'loai_binh_chon', ['HUU_ICH', 'UPVOTE', 'LIKE'], 'HUU_ICH');
        $reviewVotes = [
            [$reviewIds['rev_ai_public'], $svThao],
            [$reviewIds['rev_ai_public'], $svQuan],
            [$reviewIds['rev_swe_alumni'], $svNam],
            [$reviewIds['rev_acc_public'], $svQuan],
        ];
        foreach ($reviewVotes as [$revId, $uid]) {
            DB::table('binh_chon_danh_gia')->updateOrInsert(
                ['ma_danh_gia' => $revId, 'ma_nguoi_dung' => $uid],
                [
                    'loai_binh_chon' => $voteType,
                    'huu_ich'        => 1,
                    'created_at'     => $now->copy()->subDays(4),
                    'updated_at'     => $now->copy()->subDays(4),
                ]
            );
        }

        return $reviewIds;
    }

    private function seedWalletsAndBounties(array $courseIds, array $users, array $docs, $now): void
    {
        $svNam    = $users['students']['DTH215201'];
        $svThao   = $users['students']['DPM215202'];
        $svQuan   = $users['students']['DKD215205'];
        $svPhat   = $users['students']['DTP215207'];
        $csvTrung = $users['alumni_ok']['DTH175001']['id'];

        $txEarn    = $this->pickEnum('giao_dich_diem', 'loai_giao_dich', ['CONG_DONG_GOP', 'CONG_DIEM', 'EARN'], 'CONG_DIEM');
        $txHold    = $this->pickEnum('giao_dich_diem', 'loai_giao_dich', ['TAM_GIU_YEU_CAU', 'TAM_GIU', 'HOLD'], 'TAM_GIU');
        $txRelease = $this->pickEnum('giao_dich_diem', 'loai_giao_dich', ['GIAI_NGAN_THUONG', 'GIAI_NGAN', 'RELEASE'], 'CONG_DIEM');
        $txRefund  = $this->pickEnum('giao_dich_diem', 'loai_giao_dich', ['HOAN_DIEM_HUY', 'HOAN_TRA', 'HOAN_DIEM', 'REFUND'], 'HOAN_TRA');

        $reqOpen   = $this->pickEnum('yeu_cau_tai_lieu', 'trang_thai', ['DANG_MO', 'MO'], 'DANG_MO');
        $reqDone   = $this->pickEnum('yeu_cau_tai_lieu', 'trang_thai', ['DA_HOAN_THANH', 'HOAN_THANH'], 'DA_HOAN_THANH');
        $reqCancel = $this->pickEnum('yeu_cau_tai_lieu', 'trang_thai', ['DA_HUY', 'HUY'], 'DA_HUY');

        $catDeThi    = $this->pickEnum('yeu_cau_tai_lieu', 'phan_loai', ['DE_THI'], 'DE_THI');
        $catBaiGiang = $this->pickEnum('yeu_cau_tai_lieu', 'phan_loai', ['BAI_GIANG'], 'BAI_GIANG');
        $catBaiTap   = $this->pickEnum('yeu_cau_tai_lieu', 'phan_loai', ['BAI_TAP'], 'BAI_TAP');
        $catKhac     = $this->pickEnum('yeu_cau_tai_lieu', 'phan_loai', ['KHAC', 'BAI_TAP'], 'KHAC');

        $fulPending  = $this->pickEnum('dap_ung_yeu_cau_tai_lieu', 'trang_thai', ['CHO_DUYET', 'CHO_XAC_NHAN', 'PENDING'], 'CHO_DUYET');
        $fulAccepted = $this->pickEnum('dap_ung_yeu_cau_tai_lieu', 'trang_thai', ['CHAP_NHAN', 'DA_CHAP_NHAN', 'DA_DUYET'], 'CHAP_NHAN');

        // KỊCH BẢN 1: Yêu cầu ĐANG MỞ (80 điểm) đã có 2 bài nộp chờ chọn người thắng
        $bountyOpenTitle = '[Săn thưởng] Đề thi mẫu + Đáp án chi tiết môn Trí tuệ nhân tạo K20–K21';
        $bountyOpenId = DB::table('yeu_cau_tai_lieu')->where('tieu_de', $bountyOpenTitle)->value('ma_yeu_cau');

        if (! $bountyOpenId) {
            $bountyOpenId = DB::table('yeu_cau_tai_lieu')->insertGetId([
                'ma_mon_hoc'           => $courseIds['COS305'],
                'ma_nguoi_tao'         => $svNam,
                'tieu_de'              => $bountyOpenTitle,
                'mo_ta'                => 'Mình cần bộ đề thi tự luận các năm trước kèm lời giải chi tiết phần thuật toán A* và cây quyết định ID3 để ôn thi cuối kỳ.',
                'ten_giang_vien'       => 'TS. Trần Văn Minh',
                'phan_loai'            => $catDeThi,
                'diem_thuong'          => 80,
                'trang_thai'           => $reqOpen,
                'ma_tai_lieu_dap_ung'  => null,
                'nguoi_xac_nhan'       => null,
                'thoi_gian_xac_nhan'   => null,
                'created_at'           => $now->copy()->subDays(2),
                'updated_at'           => $now->copy()->subDays(2),
            ]);

            $walletNam = DB::table('vi_diem')->where('ma_nguoi_dung', $svNam)->first();
            if ($walletNam) {
                DB::table('vi_diem')->where('ma_vi', $walletNam->ma_vi)->update([
                    'diem_kha_dung' => max(0, $walletNam->diem_kha_dung - 80),
                    'diem_tam_giu'  => $walletNam->diem_tam_giu + 80,
                    'updated_at'    => $now,
                ]);
                $this->recordTransaction($walletNam->ma_vi, $txHold, 80, -80, 80, 'YEU_CAU_TAI_LIEU', $bountyOpenId, "hold_bounty_{$bountyOpenId}", 'Đóng băng 80 điểm thưởng cho yêu cầu tìm đề thi COS305', $now->copy()->subDays(2));
            }

            DB::table('dap_ung_yeu_cau_tai_lieu')->insert([
                'ma_yeu_cau'        => $bountyOpenId,
                'ma_tai_lieu'       => $docs['community_owned'],
                'ma_nguoi_dong_gop' => $svThao,
                'trang_thai'        => $fulPending,
                'ghi_chu_dong_gop'  => 'Mình gửi bộ ngân hàng 120 câu hỏi kèm lời giải phần A* và Minimax đầy đủ.',
                'created_at'        => $now->copy()->subDay(),
                'updated_at'        => $now->copy()->subDay(),
            ]);

            DB::table('dap_ung_yeu_cau_tai_lieu')->insert([
                'ma_yeu_cau'        => $bountyOpenId,
                'ma_tai_lieu'       => $docs['new_deletable'],
                'ma_nguoi_dong_gop' => $csvTrung,
                'trang_thai'        => $fulPending,
                'ghi_chu_dong_gop'  => 'Anh gửi tài liệu hướng dẫn giải tay A* và Minimax khóa trước, em tham khảo nhé.',
                'created_at'        => $now->copy()->subHours(8),
                'updated_at'        => $now->copy()->subHours(8),
            ]);
        }

        // KỊCH BẢN 2: Yêu cầu ĐANG MỞ (60 điểm) chưa có bài nộp
        $bountyEmptyTitle = '[Săn thưởng] Slide bài giảng + Tài liệu ôn tập Nguyên lý Kế toán chương 4-6';
        if (! DB::table('yeu_cau_tai_lieu')->where('tieu_de', $bountyEmptyTitle)->exists()) {
            $bountyEmptyId = DB::table('yeu_cau_tai_lieu')->insertGetId([
                'ma_mon_hoc'     => $courseIds['ACC202'],
                'ma_nguoi_tao'   => $svQuan,
                'tieu_de'        => $bountyEmptyTitle,
                'mo_ta'          => 'Cần tài liệu tổng hợp cách kết chuyển doanh thu, chi phí và xác định kết quả kinh doanh cuối kỳ.',
                'ten_giang_vien' => 'ThS. Lê Thị Hồng Hạnh',
                'phan_loai'      => $catBaiGiang,
                'diem_thuong'    => 60,
                'trang_thai'     => $reqOpen,
                'created_at'     => $now->copy()->subHours(12),
                'updated_at'     => $now->copy()->subHours(12),
            ]);

            $walletQuan = DB::table('vi_diem')->where('ma_nguoi_dung', $svQuan)->first();
            if ($walletQuan) {
                DB::table('vi_diem')->where('ma_vi', $walletQuan->ma_vi)->update([
                    'diem_kha_dung' => max(0, $walletQuan->diem_kha_dung - 60),
                    'diem_tam_giu'  => $walletQuan->diem_tam_giu + 60,
                    'updated_at'    => $now,
                ]);
                $this->recordTransaction($walletQuan->ma_vi, $txHold, 60, -60, 60, 'YEU_CAU_TAI_LIEU', $bountyEmptyId, "hold_bounty_{$bountyEmptyId}", 'Đóng băng 60 điểm thưởng cho yêu cầu tài liệu ACC202', $now->copy()->subHours(12));
            }
        }

        // KỊCH BẢN 3: Yêu cầu ĐÃ HOÀN THÀNH (100 điểm)
        $bountyDoneTitle = '[Đã hoàn thành] Bộ Test Case chuẩn IEEE 829 môn Kiểm thử phần mềm';
        if (! DB::table('yeu_cau_tai_lieu')->where('tieu_de', $bountyDoneTitle)->exists()) {
            $bountyDoneId = DB::table('yeu_cau_tai_lieu')->insertGetId([
                'ma_mon_hoc'                      => $courseIds['SWE302'],
                'ma_nguoi_tao'                    => $svThao,
                'tieu_de'                         => $bountyDoneTitle,
                'mo_ta'                           => 'Cần mẫu biểu đặc tả Test Case chuẩn để làm đồ án môn Kiểm thử phần mềm.',
                'ten_giang_vien'                  => 'ThS. Nguyễn Hoàng Duy',
                'phan_loai'                       => $catBaiTap,
                'diem_thuong'                     => 100,
                'trang_thai'                      => $reqDone,
                'ma_tai_lieu_dap_ung'             => $docs['version_root'],
                'nguoi_xac_nhan'                  => $svThao,
                'thoi_gian_xac_nhan'              => $now->copy()->subDays(5),
                'thoi_gian_nguoi_yeu_cau_xac_nhan'=> $now->copy()->subDays(5),
                'created_at'                      => $now->copy()->subDays(8),
                'updated_at'                      => $now->copy()->subDays(5),
            ]);

            $dapUngWin = DB::table('dap_ung_yeu_cau_tai_lieu')->insertGetId([
                'ma_yeu_cau'        => $bountyDoneId,
                'ma_tai_lieu'       => $docs['version_root'],
                'ma_nguoi_dong_gop' => $csvTrung,
                'trang_thai'        => $fulAccepted,
                'ghi_chu_dong_gop'  => 'Gửi em bộ Test Case chuẩn IEEE 829 từ đồ án khóa trước.',
                'nguoi_duyet'       => $svThao,
                'thoi_gian_duyet'   => $now->copy()->subDays(5),
                'created_at'        => $now->copy()->subDays(7),
                'updated_at'        => $now->copy()->subDays(5),
            ]);

            DB::table('yeu_cau_tai_lieu')->where('ma_yeu_cau', $bountyDoneId)->update([
                'ma_dap_ung_duoc_chon' => $dapUngWin,
            ]);

            // Yêu cầu chỉnh sửa/bổ sung sau hoàn thành (chuẩn TrangThaiYeuCauChinhSua::DANG_XU_LY)
            $editReqId = DB::table('yeu_cau_chinh_sua_dong_gop')->insertGetId([
                'ma_yeu_cau'         => $bountyDoneId,
                'ma_dap_ung'         => $dapUngWin,
                'ma_nguoi_yeu_cau'   => $svThao,
                'ma_nguoi_dong_gop'  => $csvTrung,
                'ly_do_chinh_sua'    => 'Nhờ anh bổ sung thêm bộ kịch bản kiểm thử API RESTful và kiểm thử bảo mật CSRF/XSS giúp nhóm em với ạ!',
                'trang_thai'         => 'DANG_XU_LY',
                'thoi_gian_phan_hoi' => $now->copy()->subHours(4),
                'ngay_tao'           => $now->copy()->subHours(10),
                'ngay_cap_nhat'      => $now->copy()->subHours(4),
            ]);

            DB::table('lan_nop_tai_lieu_thay_the')->insert([
                'ma_yeu_cau_chinh_sua'        => $editReqId,
                'ma_tai_lieu'                 => $docs['version_v11'],
                'ma_nguoi_nop'                => $csvTrung,
                'ghi_chu'                     => 'Anh đã bổ sung phụ lục 15 test case kiểm thử API RESTful và Rate Limiting trong bản v1.1 nhé.',
                'la_phien_ban_duoc_chap_nhan' => 0,
                'ngay_tao'                    => $now->copy()->subHours(4),
                'ngay_cap_nhat'               => $now->copy()->subHours(4),
            ]);

            $walletTrung = DB::table('vi_diem')->where('ma_nguoi_dung', $csvTrung)->first();
            if ($walletTrung) {
                $this->recordTransaction($walletTrung->ma_vi, $txRelease, 100, 100, 0, 'YEU_CAU_TAI_LIEU', $bountyDoneId, "release_bounty_{$bountyDoneId}", 'Nhận 100 điểm thưởng giải ngân từ yêu cầu tài liệu SWE302', $now->copy()->subDays(5));
            }
        }

        // KỊCH BẢN 4: Yêu cầu ĐÃ HỦY (50 điểm)
        $bountyCancelTitle = '[Đã hủy] Tìm tài liệu thực hành Phân tích dữ liệu nâng cao';
        if (! DB::table('yeu_cau_tai_lieu')->where('tieu_de', $bountyCancelTitle)->exists()) {
            $bountyCancelId = DB::table('yeu_cau_tai_lieu')->insertGetId([
                'ma_mon_hoc'   => $courseIds['DAT201'],
                'ma_nguoi_tao' => $svPhat,
                'tieu_de'      => $bountyCancelTitle,
                'mo_ta'        => 'Người tạo hủy yêu cầu vì đã tìm thấy giáo trình phù hợp trên thư viện khoa.',
                'phan_loai'    => $catKhac,
                'diem_thuong'  => 50,
                'trang_thai'   => $reqCancel,
                'created_at'   => $now->copy()->subDays(6),
                'updated_at'   => $now->copy()->subDays(4),
            ]);

            $walletPhat = DB::table('vi_diem')->where('ma_nguoi_dung', $svPhat)->first();
            if ($walletPhat) {
                $this->recordTransaction($walletPhat->ma_vi, $txRefund, 50, 50, -50, 'YEU_CAU_TAI_LIEU', $bountyCancelId, "refund_bounty_{$bountyCancelId}", 'Hoàn trả 50 điểm tạm giữ do hủy yêu cầu tìm tài liệu', $now->copy()->subDays(4));
            }
        }

        $walletNam = DB::table('vi_diem')->where('ma_nguoi_dung', $svNam)->first();
        if ($walletNam) {
            $this->recordTransaction($walletNam->ma_vi, $txEarn, 20, 20, 0, 'TAI_LIEU', $docs['new_deletable'], "earn_doc_{$docs['new_deletable']}", 'Cộng 20 điểm thưởng đóng góp tài liệu học phần COS305', $now->copy()->subHours(2));
        }
    }

    private function recordTransaction(
        int $walletId,
        string $type,
        int $points,
        int $deltaAvail,
        int $deltaHeld,
        string $refType,
        int $refId,
        string $idempotencyKey,
        string $desc,
        $createdAt
    ): void {
        if (DB::table('giao_dich_diem')->where('khoa_chong_trung', $idempotencyKey)->exists()) {
            return;
        }

        DB::table('giao_dich_diem')->insert([
            'ma_vi'             => $walletId,
            'loai_giao_dich'    => $type,
            'so_diem'           => $points,
            'thay_doi_kha_dung' => $deltaAvail,
            'thay_doi_tam_giu'  => $deltaHeld,
            'loai_tham_chieu'   => $refType,
            'ma_tham_chieu'     => $refId,
            'khoa_chong_trung'  => $idempotencyKey,
            'mo_ta'             => $desc,
            'thoi_gian_tao'     => $createdAt,
        ]);
    }

    private function seedModerationAuditAndNotifications(array $users, array $docs, array $reviewIds, $now): void
    {
        $svNam   = $users['students']['DTH215201'];
        $svThao  = $users['students']['DPM215202'];
        $svToan  = $users['students']['DQK215203'];
        $svNhi   = $users['students']['DVN215210'];
        $modId   = $users['mods'][0];
        $adminId = $users['admins'][0];

        $reasonFormat = $this->pickEnum('bao_cao_vi_pham', 'ly_do', ['SAI_DINH_DANG', 'SAI_NOI_DUNG', 'SPAM', 'KHAC'], 'KHAC');
        $reasonSpam   = $this->pickEnum('bao_cao_vi_pham', 'ly_do', ['NOI_DUNG_RAC', 'SPAM', 'KHAC'], 'KHAC');
        $reasonOther  = $this->pickEnum('bao_cao_vi_pham', 'ly_do', ['KHAC', 'SPAM'], 'KHAC');
        $repPending   = $this->pickEnum('bao_cao_vi_pham', 'trang_thai_xu_ly', ['CHO_XU_LY', 'PENDING'], 'CHO_XU_LY');

        $docReporters = [
            [$svNam,  $reasonFormat, 'Tệp tải lên là file .txt chứa nội dung quảng cáo, không phải đề thi như tiêu đề.'],
            [$svThao, $reasonSpam,   'Nội dung không liên quan gì đến môn Nghiệp vụ hướng dẫn du lịch TOU201.'],
            [$svToan, $reasonOther,  'Đề nghị kiểm duyệt viên gỡ bỏ tệp rác làm nhiễu kết quả tìm kiếm môn học.'],
        ];
        foreach ($docReporters as [$reporterId, $reason, $detail]) {
            DB::table('bao_cao_vi_pham')->updateOrInsert(
                [
                    'ma_tai_lieu'      => $docs['invalid_reported'],
                    'ma_nguoi_bao_cao' => $reporterId,
                ],
                [
                    'ly_do'            => $reason,
                    'chi_tiet_loi'     => $detail,
                    'trang_thai_xu_ly' => $repPending,
                    'ma_nguoi_xu_ly'   => null,
                    'ly_do_xu_ly'      => null,
                    'xu_ly_luc'        => null,
                    'created_at'       => $now->copy()->subDay(),
                    'updated_at'       => $now->copy()->subDay(),
                ]
            );
        }

        $repStatusPending = $this->pickEnum('bao_cao_danh_gia', 'trang_thai', ['CHO_XU_LY', 'PENDING'], 'CHO_XU_LY');
        $repReasonDefame  = $this->pickEnum('bao_cao_danh_gia', 'ly_do', ['BOI_NHO', 'XUC_PHAM', 'SPAM', 'KHAC'], 'KHAC');
        $repReasonCourse  = $this->pickEnum('bao_cao_danh_gia', 'ly_do', ['KHAC', 'SPAM'], 'KHAC');
        $targetLecturer   = $this->pickEnum('bao_cao_danh_gia', 'loai_doi_tuong', ['GIANG_VIEN', 'MON_HOC'], 'MON_HOC');
        $targetCourse     = $this->pickEnum('bao_cao_danh_gia', 'loai_doi_tuong', ['MON_HOC'], 'MON_HOC');

        if (! DB::table('bao_cao_danh_gia')->where('ma_danh_gia', $reviewIds['rev_reported_lecturer'])->exists()) {
            DB::table('bao_cao_danh_gia')->insert([
                'ma_danh_gia'       => $reviewIds['rev_reported_lecturer'],
                'ma_danh_gia_cu'    => null,
                'loai_doi_tuong'    => $targetLecturer,
                'ten_giang_vien'    => 'ThS. Nguyễn Văn X',
                'ma_nguoi_bao_cao'  => $svToan,
                'ly_do'             => $repReasonDefame,
                'chi_tiet'          => 'Bình luận nêu đích danh tên giảng viên kèm nhận xét mang tính công kích cá nhân.',
                'snapshot_noi_dung' => 'Môn học chấm điểm quá khắt khe, thầy Nguyễn Văn X giảng bài khó hiểu và cho đề thi đánh đố sinh viên.',
                'trang_thai'        => $repStatusPending,
                'nguoi_xu_ly'       => null,
                'thoi_gian_xu_ly'   => null,
                'ghi_chu_xu_ly'     => null,
                'created_at'        => $now->copy()->subHours(7),
                'updated_at'        => $now->copy()->subHours(7),
            ]);
        }

        if (! DB::table('bao_cao_danh_gia')->where('ma_danh_gia', $reviewIds['rev_ai_anon'])->exists()) {
            DB::table('bao_cao_danh_gia')->insert([
                'ma_danh_gia'       => $reviewIds['rev_ai_anon'],
                'ma_danh_gia_cu'    => null,
                'loai_doi_tuong'    => $targetCourse,
                'ten_giang_vien'    => null,
                'ma_nguoi_bao_cao'  => $svNhi,
                'ly_do'             => $repReasonCourse,
                'chi_tiet'          => 'Kiểm thử báo cáo đánh giá học phần ở Trung tâm kiểm duyệt hợp nhất.',
                'snapshot_noi_dung' => 'Bài tập thực hành hàng tuần khá nhiều nên các bạn cần ôn Python trước khi vào học phần này.',
                'trang_thai'        => $repStatusPending,
                'nguoi_xu_ly'       => null,
                'thoi_gian_xu_ly'   => null,
                'ghi_chu_xu_ly'     => null,
                'created_at'        => $now->copy()->subHours(3),
                'updated_at'        => $now->copy()->subHours(3),
            ]);
        }

        if (DB::table('lich_su_trang_thai_nguoi_dung')->where('ma_nguoi_dung', $svNhi)->count() === 0) {
            DB::table('lich_su_trang_thai_nguoi_dung')->insert([
                'ma_nguoi_dung'      => $svNhi,
                'ma_nguoi_thuc_hien' => $adminId,
                'trang_thai_cu'      => 'DANG_HOAT_DONG',
                'trang_thai_moi'     => 'DANG_HOAT_DONG',
                'ly_do'              => 'Cảnh báo vi phạm lần 1 do tải lên tệp sai định dạng học phần TOU201.',
                'hanh_dong'          => $this->pickEnum('lich_su_trang_thai_nguoi_dung', 'hanh_dong', ['CANH_BAO_VI_PHAM', 'CANH_BAO', 'CAP_NHAT'], 'CANH_BAO'),
                'created_at'         => $now->copy()->subDay(),
                'updated_at'         => $now->copy()->subDay(),
            ]);
        }

        if (DB::table('lich_su_phan_quyen_nguoi_dung')->where('ma_nguoi_dung', $modId)->count() === 0) {
            DB::table('lich_su_phan_quyen_nguoi_dung')->insert([
                'ma_nguoi_dung'      => $modId,
                'ma_nguoi_thuc_hien' => $users['super_admin'],
                'vai_tro_cu'         => 'SINH_VIEN',
                'vai_tro_moi'        => 'KIEM_DUYET_VIEN',
                'cap_quan_tri_cu'    => null,
                'cap_quan_tri_moi'   => null,
                'ma_khoa_cu'         => 1,
                'ma_khoa_moi'        => 1,
                'ly_do'              => 'Bổ nhiệm Kiểm duyệt viên phụ trách học liệu Khoa Công nghệ thông tin.',
                'created_at'         => $now->copy()->subDays(28),
                'updated_at'         => $now->copy()->subDays(28),
            ]);
        }

        if (! DB::table('nhat_ky_kiem_toan')->where('mo_ta', 'Nạp dữ liệu báo cáo tổng hợp toàn hệ thống (40 tài khoản, 8 Khoa, 43 Ngành)')->exists()) {
            DB::table('nhat_ky_kiem_toan')->insert([
                'ma_nguoi_thuc_hien' => $users['super_admin'],
                'hanh_dong'          => 'NAP_SINH_VIEN_RAW',
                'loai_doi_tuong'     => 'SINH_VIEN_RAW',
                'ma_doi_tuong'       => 1,
                'mo_ta'              => 'Nạp dữ liệu báo cáo tổng hợp toàn hệ thống (40 tài khoản, 8 Khoa, 43 Ngành)',
                'du_lieu_cu'         => null,
                'du_lieu_moi'        => json_encode(['so_khoa' => 8, 'so_nganh' => 43, 'so_tai_khoan_moi' => 40], JSON_UNESCAPED_UNICODE),
                'dia_chi_ip'         => '127.0.0.1',
                'user_agent'         => 'Artisan/BaoCaoTongHopSeeder',
                'created_at'         => $now,
            ]);
        }

        $notiItems = [
            [
                'user'     => $svNam,
                'loai'     => 'BOUNTY_CONTRIBUTED',
                'category' => 'PERSONAL',
                'url'      => '/yeu-cau-tai-lieu/1',
                'title'    => 'Có 2 tài liệu mới đáp ứng yêu cầu săn thưởng của bạn',
                'body'     => 'Yêu cầu "[Săn thưởng] Đề thi mẫu + Đáp án chi tiết môn Trí tuệ nhân tạo K20–K21" vừa nhận được tài liệu đóng góp mới.',
            ],
            [
                'user'     => $svThao,
                'loai'     => 'CORRECTION_REPLACEMENT_SUBMITTED',
                'category' => 'PERSONAL',
                'url'      => '/yeu-cau-tai-lieu/3',
                'title'    => 'Có phiên bản tài liệu thay thế mới chờ nghiệm thu',
                'body'     => 'Nguyễn Thành Trung đã gửi phiên bản thay thế v1.1 cho yêu cầu săn thưởng môn Kiểm thử phần mềm của bạn.',
            ],
            [
                'user'     => $modId,
                'loai'     => 'KYC_SUBMITTED',
                'category' => 'WORK_ITEM',
                'url'      => '/quan-tri/yeu-cau-xac-thuc',
                'title'    => 'Có 5 hồ sơ KYC Cựu sinh viên và 3 báo cáo vi phạm mới chờ xử lý',
                'body'     => 'Vui lòng kiểm tra hàng đợi xét duyệt KYC và Trung tâm báo cáo vi phạm hợp nhất.',
            ],
        ];

        foreach ($notiItems as $n) {
            if (! DB::table('notifications')->where('notifiable_id', $n['user'])->where('tieu_de', $n['title'])->exists()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'notifiable_type' => 'App\\Models\\NguoiDung',
                    'notifiable_id'   => $n['user'],
                    'loai'            => $n['loai'],
                    'tieu_de'         => $n['title'],
                    'noi_dung'        => $n['body'],
                    'du_lieu'         => json_encode([
                        'type'       => $n['loai'],
                        'category'   => $n['category'],
                        'title'      => $n['title'],
                        'message'    => $n['body'],
                        'action_url' => $n['url'],
                        'source'     => 'BaoCaoTongHopSeeder',
                    ], JSON_UNESCAPED_UNICODE),
                    'da_doc_luc'      => null,
                    'created_at'      => $now->copy()->subHour(),
                    'updated_at'      => $now->copy()->subHour(),
                ]);
            }
        }
    }

    private function createRealPdfFile(string $absPath, string $title, array $lines): void
    {
        $cleanLines = array_merge([$this->toAscii($title), str_repeat('-', 68)], array_map([$this, 'toAscii'], $lines));

        $stream  = "BT\n/F1 12 Tf\n50 740 Td\n18 TL\n";
        foreach ($cleanLines as $idx => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            if ($idx === 0) {
                $stream .= "({$escaped}) Tj\n";
            } else {
                $stream .= "T* ({$escaped}) Tj\n";
            }
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        File::put($absPath, $pdf);
    }

    private function createRealDocxFile(string $absPath, string $title, array $paragraphs): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->createRealPdfFile($absPath, $title, $paragraphs);
            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($absPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            File::put($absPath, implode("\n", $paragraphs));
            return;
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $bodyXml = '<w:p><w:r><w:rPr><w:b/></w:rPr><w:t>' . htmlspecialchars($title, ENT_XML1) . '</w:t></w:r></w:p>';
        foreach ($paragraphs as $p) {
            $bodyXml .= '<w:p><w:r><w:t>' . htmlspecialchars($p, ENT_XML1) . '</w:t></w:r></w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $bodyXml . '</w:body>'
            . '</w:document>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();
    }

    private function generateRealKycImage(string $absPath, string $ext, string $fullName, string $mssv, string $gradYear, string $docType): void
    {
        if (function_exists('imagecreatetruecolor')) {
            $w = 820;
            $h = 520;
            $img = imagecreatetruecolor($w, $h);

            $bg     = imagecolorallocate($img, 248, 250, 252);
            $navy   = imagecolorallocate($img, 0, 91, 170);
            $gold   = imagecolorallocate($img, 217, 119, 6);
            $dark   = imagecolorallocate($img, 30, 41, 59);
            $red    = imagecolorallocate($img, 220, 38, 38);
            $white  = imagecolorallocate($img, 255, 255, 255);

            imagefilledrectangle($img, 0, 0, $w, $h, $bg);
            imagerectangle($img, 16, 16, $w - 16, $h - 16, $navy);
            imagerectangle($img, 22, 22, $w - 22, $h - 22, $gold);
            imagefilledrectangle($img, 24, 24, $w - 24, 105, $navy);

            imagestring($img, 5, 45, 45, 'TRUONG DAI HOC AN GIANG - DHQG-HCM (AGU)', $white);
            imagestring($img, 3, 45, 72, 'HO SO MINH CHUNG XAC THUC CUU SINH VIEN (KYC)', $white);

            imagestring($img, 5, 50, 145, 'LOAI MINH CHUNG: ' . $this->toAscii($docType), $navy);
            imagestring($img, 4, 50, 195, 'Ho va ten: ' . $this->toAscii($fullName), $dark);
            imagestring($img, 4, 50, 235, 'Ma so sinh vien (MSSV): ' . $mssv, $dark);
            imagestring($img, 4, 50, 275, 'Nam tot nghiep: ' . $gradYear, $dark);
            imagestring($img, 3, 50, 325, 'Trang thai doi soat: Du lieu minh chung hop le phuc vu kiem duyet.', $dark);

            imageellipse($img, 650, 370, 160, 160, $red);
            imagestring($img, 4, 595, 355, 'DA XAC NHAN', $red);
            imagestring($img, 3, 610, 378, 'AGU - QSA', $red);

            if ($ext === 'jpg') {
                imagejpeg($img, $absPath, 90);
            } else {
                imagepng($img, $absPath);
            }
            imagedestroy($img);
            return;
        }

        $fallbackPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put($absPath, $fallbackPng);
    }

    private function toAscii(string $str): string
    {
        return Str::ascii($str);
    }
}
