jQuery(document).ready(function($){
    $('#delete-test-form').on('submit', function(e){
        var ten = $('#tenLoai').val();
        if(!confirm("Bạn có chắc muốn xóa toàn bộ đề \""+ten+"\" ? Dữ liệu liên quan sẽ mất!")) {
            e.preventDefault();
        }
    });
});
