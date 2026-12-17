// Electronics BOM 包内脚本：仅随本包资源发布，不注册全局行为。
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ebom-table tbody tr').forEach(function (row) {
        row.addEventListener('dblclick', function () {
            row.classList.toggle('ebom-row-selected');
        });
    });
});
