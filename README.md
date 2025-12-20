Mục đích và phạm vi
Plugin DASS21 là một hệ thống quản lý kiểm tra tâm lý và tư vấn dựa trên WordPress được thiết kế cho các cơ sở giáo dục. Nó cung cấp một nền tảng toàn diện để thực hiện đánh giá tâm lý DASS-21 (Thang đo trầm cảm, lo âu, căng thẳng) và quản lý quy trình tư vấn tiếp theo cho sinh viên.

Mục đích của hệ thống
Plugin DASS21 thực hiện ba chức năng chính:

Đánh giá tâm lý : Cho phép sinh viên thực hiện các bài kiểm tra tâm lý tiêu chuẩn (chủ yếu là DASS-21) thông qua giao diện web, với tính năng chấm điểm và phân loại kết quả tự động.

Quản lý kết quả : Cung cấp cho quản trị viên các công cụ để xem, phân tích và xuất kết quả kiểm tra của toàn bộ học sinh, với tính năng mã hóa tích hợp cho dữ liệu nhạy cảm.

Quy trình tư vấn : Hỗ trợ quá trình giới thiệu tư vấn bằng cách cho phép sinh viên yêu cầu đặt lịch hẹn, quản trị viên lên lịch và phân công nhân viên tư vấn, và theo dõi trạng thái phiên tư vấn thông qua một quy trình được xác định rõ.

Năng lực cốt lõi
Khả năng	Sự miêu tả	Các thành phần chính
Quản lý sinh viên	Các thao tác CRUD, nhập CSV, liên kết người dùng WordPress	admin-students.php, sinhvienbàn, taikhoanlienketbàn
Quản lý bài kiểm tra	Giao diện làm bài kiểm tra, API REST, lưu đáp án theo thời gian thực.	test-manager-rest.php, shortcodes-test.php, baitestbàn
Chấm điểm tự động	Tính toán dựa trên công thức, phân loại mức độ nghiêm trọng	test-manager.php, ketquabaitestbàn, mucdophanloaibàn
Xem kết quả	Lịch sử sinh viên, phân tích quản trị, xuất CSV	shortcodes-history.php, admin-pages.php,exports.php
Quản lý tư vấn	Lên lịch hẹn, phân công nhân viên, quy trình làm việc theo trạng thái	shortcodes-thamvan.php, admin-pages.php, thamvanbàn
Bảo vệ dữ liệu	Mã hóa AES-256-GCM, kiểm soát truy cập, xác minh nonce.	crypto.php,security.php
