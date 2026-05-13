                </div>
            </section>
        </div>

        <!-- 页脚 -->
        <footer class="main-footer">
            <strong>Copyright &copy; 2024 <a href="#">BookMart</a>.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> <?= APP_VERSION ?>
            </div>
        </footer>
    </div>

    <!-- JavaScript框架 -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

    <!-- 自定义JavaScript -->
    <script>
        $(document).ready(function() {
            // 自动关闭提示消息
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);

            // 确认删除对话框
            $(document).on('click', '.btn-delete', function(e) {
                e.preventDefault();
                
                if (confirm('确定要删除这个项目吗？此操作不可撤销。')) {
                    var url = $(this).attr('href') || $(this).data('url');
                    if (url) {
                        window.location.href = url;
                    }
                }
            });

            // AJAX表单提交
            $(document).on('submit', '.ajax-form', function(e) {
                e.preventDefault();
                
                var form = $(this);
                var submitBtn = form.find('button[type="submit"]');
                var originalText = submitBtn.html();
                
                // 显示加载状态
                submitBtn.html('<span class="loading"></span> 处理中...').prop('disabled', true);
                
                $.ajax({
                    url: form.attr('action'),
                    method: form.attr('method') || 'POST',
                    data: form.serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showAlert('success', response.message || '操作成功');
                            
                            // 如果有重定向地址，则跳转
                            if (response.redirect) {
                                setTimeout(function() {
                                    window.location.href = response.redirect;
                                }, 1500);
                            }
                        } else {
                            showAlert('error', response.message || '操作失败');
                        }
                    },
                    error: function() {
                        showAlert('error', '网络错误，请稍后重试');
                    },
                    complete: function() {
                        // 恢复按钮状态
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // 图片预览
            $(document).on('change', 'input[type="file"]', function() {
                var input = this;
                var preview = $(input).siblings('.image-preview');
                
                if (input.files && input.files[0]) {
                    var reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (preview.length === 0) {
                            preview = $('<img class="image-preview img-thumbnail mt-2" style="max-width: 200px;">');
                            $(input).after(preview);
                        }
                        preview.attr('src', e.target.result).show();
                    };
                    
                    reader.readAsDataURL(input.files[0]);
                }
            });

            // 数据表格搜索
            $('#dataTable').on('input', '.search-input', function() {
                var value = $(this).val().toLowerCase();
                $('#dataTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // 批量操作
            $('#selectAll').change(function() {
                $('.item-checkbox').prop('checked', $(this).is(':checked'));
                updateBatchActions();
            });

            $(document).on('change', '.item-checkbox', function() {
                var total = $('.item-checkbox').length;
                var checked = $('.item-checkbox:checked').length;
                
                $('#selectAll').prop('checked', checked === total);
                updateBatchActions();
            });

            function updateBatchActions() {
                var checked = $('.item-checkbox:checked').length;
                $('.batch-actions').toggle(checked > 0);
                $('.selected-count').text(checked);
            }

            // 批量删除
            $(document).on('click', '.btn-batch-delete', function() {
                var selected = $('.item-checkbox:checked');
                if (selected.length === 0) {
                    showAlert('warning', '请选择要删除的项目');
                    return;
                }

                if (confirm('确定要删除选中的 ' + selected.length + ' 个项目吗？')) {
                    var ids = selected.map(function() {
                        return $(this).val();
                    }).get();

                    $.ajax({
                        url: $(this).data('url'),
                        method: 'POST',
                        data: {
                            action: 'batch_delete',
                            ids: ids,
                            csrf_token: $('meta[name="csrf-token"]').attr('content')
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showAlert('success', response.message);
                                location.reload();
                            } else {
                                showAlert('error', response.message);
                            }
                        },
                        error: function() {
                            showAlert('error', '网络错误，请稍后重试');
                        }
                    });
                }
            });

            // 状态切换
            $(document).on('click', '.status-toggle', function() {
                var element = $(this);
                var url = element.data('url');
                var currentStatus = element.data('status');
                
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        action: 'toggle_status',
                        current_status: currentStatus,
                        csrf_token: $('meta[name="csrf-token"]').attr('content')
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function() {
                        showAlert('error', '操作失败');
                    }
                });
            });
        });

        // 显示提示消息
        function showAlert(type, message) {
            var alertClass = 'alert-info';
            var icon = 'fa-info-circle';
            
            switch(type) {
                case 'success':
                    alertClass = 'alert-success';
                    icon = 'fa-check-circle';
                    break;
                case 'error':
                case 'danger':
                    alertClass = 'alert-danger';
                    icon = 'fa-exclamation-triangle';
                    break;
                case 'warning':
                    alertClass = 'alert-warning';
                    icon = 'fa-exclamation-triangle';
                    break;
            }
            
            var alert = $('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                '<i class="fas ' + icon + ' mr-2"></i>' + message +
                '<button type="button" class="close" data-dismiss="alert">' +
                '<span aria-hidden="true">&times;</span>' +
                '</button>' +
                '</div>');
            
            $('.content .container-fluid').prepend(alert);
            
            setTimeout(function() {
                alert.fadeOut('slow', function() {
                    $(this).remove();
                });
            }, 5000);
        }

        // 格式化数字
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        // 格式化文件大小
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // 复制到剪贴板
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                showAlert('success', '已复制到剪贴板');
            }, function() {
                showAlert('error', '复制失败');
            });
        }
    </script>

    <!-- 页面特定的JavaScript -->
    <?php if (isset($additionalJS)): ?>
        <?= $additionalJS ?>
    <?php endif; ?>

</body>
</html>