<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{$title}}消息记录</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f0f2f5;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: #3b5998;
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1rem;
        }

        .load-older {
            background: #f5f6f7;
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #dddfe2;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .load-older:hover {
            background: #e9ebee;
        }

        .load-older span {
            color: #3b5998;
            font-weight: 1000;
        }

        .load-older i {
            color: #3b5998;
        }

        .load-older.disabled {
            opacity: 0.7;
            cursor: default;
        }

        .load-older.loading {
            cursor: default;
        }

        .load-older.loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .messages-container {
            height: 680px;
            overflow-y: auto;
            padding: 20px;
            background: #f0f2f5;
        }

        .message {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            max-width: 80%;
        }

        .message.incoming {
            align-items: flex-start;
        }

        .message.outgoing {
            align-items: flex-end;
            margin-left: auto;
        }

        .message-info {
            font-size: 0.8rem;
            color: #65676b;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .message-info .time {
            font-size: 0.75rem;
        }

        .message-bubble {
            padding: 12px 16px;
            border-radius: 18px;
            position: relative;
            line-height: 1.4;
            word-break: break-word;
        }

        .message.incoming .message-bubble {
            background: white;
            border-top-left-radius: 4px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .message.outgoing .message-bubble {
            background: #0084ff;
            color: white;
            border-top-right-radius: 4px;
        }

        .message-img {
            max-width: 300px;
            border-radius: 12px;
            margin-top: 8px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: transform 0.2s;
        }

        .message-img:hover {
            transform: scale(1.02);
        }

        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #3b5998;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
            flex-shrink: 0;
        }

        .status-badge {
            background: #f0f2f5;
            color: #65676b;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 10px;
            margin-left: 10px;
        }

        .search-box {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #dddfe2;
            display: flex;
            gap: 10px;
        }

        .search-box input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #dddfe2;
            border-radius: 20px;
            outline: none;
        }

        .search-box input:focus {
            border-color: #0084ff;
        }

        .search-box button {
            background: #3b5998;
            color: white;
            border: none;
            border-radius: 20px;
            padding: 0 20px;
            cursor: pointer;
            font-weight: 600;
        }

        /* 模态框样式 */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
        }

        .modal-content img {
            width: auto;
            height: auto;
            max-width: 100%;
            max-height: 80vh;
            border-radius: 8px;
        }

        .close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-caption {
            color: white;
            text-align: center;
            margin-top: 15px;
            font-size: 1.2rem;
        }

        .pagination-info {
            text-align: center;
            padding: 10px;
            font-size: 0.9rem;
            color: #65676b;
            background: #f5f6f7;
            border-bottom: 1px solid #dddfe2;
        }

        @media (max-width: 768px) {
            .message {
                max-width: 90%;
            }

            .container {
                border-radius: 0;
            }

            body {
                padding: 0;
            }

            .message-img {
                max-width: 250px;
            }
        }
    </style>
</head>
<body>
<div class="container">

    <div class="pagination-info" id="paginationInfo">
        <p>{{$title}}</p>
        第 <span id="currentPage">1</span> 页，共 <span id="totalPages">1</span> 页，总计 <span id="totalItems">0</span> 条消息
    </div>

    <div class="load-older" id="loadOlder">
        <i class="fas fa-history"></i>
        <span>点击加载旧消息</span>
    </div>

    <div class="messages-container" id="messagesContainer">
        <!-- 消息将通过JavaScript动态添加 -->
    </div>

{{--    <div class="search-box">--}}
{{--        <input type="text" placeholder="搜索消息...">--}}
{{--        <button>搜索</button>--}}
{{--    </div>--}}
</div>

<!-- 图片模态框 -->
<div id="imageModal" class="modal">
    <span class="close">&times;</span>
    <div class="modal-content">
        <img id="modalImage" src="" alt="放大图片">
        <div id="modalCaption" class="modal-caption"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const messagesContainer = document.getElementById('messagesContainer');
        const loadOlderButton = document.getElementById('loadOlder');
        const paginationInfo = document.getElementById('paginationInfo');
        const currentPageSpan = document.getElementById('currentPage');
        const totalPagesSpan = document.getElementById('totalPages');
        const totalItemsSpan = document.getElementById('totalItems');

        // 分页状态
        let pagination = {
            current_page: 1,
            last_page: 1,
            total: 0,
            loading: false
        };

        // 获取模态框元素
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        const captionText = document.getElementById('modalCaption');
        const closeModal = document.querySelector('.close');

        // 从接口获取消息数据
        async function fetchMessages(page = 1) {
            try {
                let apiUrl = "{{admin_url('api/messagerecord')}}"
                const response = await fetch(`${apiUrl}?page=${page}&chat_id=`+{{$chat_id}});
                if (!response.ok) {
                    throw new Error('网络响应不正常');
                }
                return await response.json();
            } catch (error) {
                console.error('获取消息失败:', error);
                // 如果接口失败，使用模拟数据
                // return getMockMessages(page);
                return [];
            }
        }

        // 模拟消息数据（如果接口不可用）
        function getMockMessages(page) {
            // 模拟分页数据
            const allMessages = [
                {
                    id: 1,
                    tg_id: 123456789,
                    content: '你好，请问这个产品有货吗？',
                    photo: null,
                    created_at: '2023-10-15 09:30:25',
                    status: 1
                },
                {
                    id: 2,
                    tg_id: 987654321,
                    content: '是的，目前有库存。您需要多少？',
                    photo: null,
                    created_at: '2023-10-15 09:32:41',
                    status: 1
                },
                {
                    id: 3,
                    tg_id: 123456789,
                    content: '我想订购20个，有折扣吗？',
                    photo: null,
                    created_at: '2023-10-15 09:35:12',
                    status: 1
                },
                {
                    id: 4,
                    tg_id: 987654321,
                    content: '这是我们的产品图片',
                    photo: 'https://picsum.photos/400/300',
                    created_at: '2023-10-15 09:36:05',
                    status: 1
                },
                {
                    id: 5,
                    tg_id: 987654321,
                    content: '订购20个的话我们可以给您9折优惠',
                    photo: null,
                    created_at: '2023-10-15 09:37:22',
                    status: 1
                },
                {
                    id: 6,
                    tg_id: 123456789,
                    content: '太好了！那我现在下单',
                    photo: null,
                    created_at: '2023-10-15 09:38:40',
                    status: 1
                },
                {
                    id: 7,
                    tg_id: 987654321,
                    content: '感谢您的订购！这是订单详情',
                    photo: 'https://picsum.photos/500/400',
                    created_at: '2023-10-15 09:40:15',
                    status: 1
                },
                {
                    id: 8,
                    tg_id: 123456789,
                    content: '我已经完成支付了',
                    photo: null,
                    created_at: '2023-10-15 09:42:30',
                    status: 1
                },
                {
                    id: 9,
                    tg_id: 987654321,
                    content: '已收到您的付款，我们将尽快发货',
                    photo: null,
                    created_at: '2023-10-15 09:45:12',
                    status: 1
                },
                {
                    id: 10,
                    tg_id: 123456789,
                    content: '谢谢！期待收到商品',
                    photo: null,
                    created_at: '2023-10-15 09:46:50',
                    status: 1
                },
                {
                    id: 11,
                    tg_id: 987654321,
                    content: '不客气，有任何问题随时联系我们',
                    photo: null,
                    created_at: '2023-10-15 09:48:22',
                    status: 1
                },
                {
                    id: 12,
                    tg_id: 123456789,
                    content: '好的，我会的',
                    photo: null,
                    created_at: '2023-10-15 09:50:05',
                    status: 1
                },
                {
                    id: 13,
                    tg_id: 987654321,
                    content: '这是我们的物流跟踪信息',
                    photo: 'https://picsum.photos/450/350',
                    created_at: '2023-10-15 09:52:40',
                    status: 1
                },
                {
                    id: 14,
                    tg_id: 123456789,
                    content: '看到了，谢谢',
                    photo: null,
                    created_at: '2023-10-15 09:55:18',
                    status: 1
                },
                {
                    id: 15,
                    tg_id: 987654321,
                    content: '祝您生活愉快！',
                    photo: null,
                    created_at: '2023-10-15 09:58:02',
                    status: 1
                }
            ];

            // 每页5条消息
            const perPage = 5;
            const startIndex = (page - 1) * perPage;
            const endIndex = startIndex + perPage;
            const pageMessages = allMessages.slice(startIndex, endIndex);

            return {
                current_page: page,
                data: pageMessages,
                last_page: Math.ceil(allMessages.length / perPage),
                total: allMessages.length,
                per_page: perPage
            };
        }

        // 添加消息到容器
        function addMessage(message, isOld = false) {
            const messageEl = document.createElement('div');
            messageEl.className = `message ${message.tg_id === 123456789 ? 'outgoing' : 'incoming'}`;

            // 格式化时间
            const timeString = message.created_at;

            messageEl.innerHTML = `
                    <div class="message-info">
                        <div class="time">${timeString}</div>
                        <div class="user-id">用户: ${message.tg_id}</div>
                        <div class="user-id">${message.user.username?'@'+message.user.username:''}</div>
                        <div class="user-id">${message.user.first_name??''} ${message.user.last_name??''}</div>

                    </div>
                    <div class="message-bubble">
                        ${message.content}
                        ${message.photo ? `<img src="${message.photo}" class="message-img" alt="消息图片" data-caption="${message.content}">` : ''}
                    </div>
                `;

            if (isOld) {
                messagesContainer.insertBefore(messageEl, messagesContainer.firstChild);
            } else {
                messagesContainer.appendChild(messageEl);
            }

            // 为新添加的图片添加点击事件
            if (message.photo) {
                const imgElement = messageEl.querySelector('.message-img');
                imgElement.addEventListener('click', function() {
                    openModal(this.src, this.getAttribute('data-caption'));
                });
            }
        }

        // 更新分页信息
        function updatePaginationInfo(data) {
            pagination.current_page = data.current_page;
            pagination.last_page = data.last_page;
            pagination.total = data.total;
            currentPageSpan.textContent = data.current_page;
            totalPagesSpan.textContent = data.last_page;
            totalItemsSpan.textContent = data.total;

            // 更新加载按钮状态
            if (data.current_page >= data.last_page) {
                loadOlderButton.classList.add('disabled');
                loadOlderButton.innerHTML = '<i class="fas fa-check-circle"></i><span>已加载所有历史消息</span>';
            } else {
                loadOlderButton.classList.remove('disabled');
                loadOlderButton.innerHTML = '<i class="fas fa-history"></i><span>点击加载更多消息</span>';
            }
            pagination.loading = false;
            loadOlderButton.classList.remove('loading');
        }

        // 打开模态框显示大图
        function openModal(src, caption) {
            modal.style.display = 'flex';
            modalImg.src = src;
            captionText.textContent = caption || '消息图片';
        }

        // 关闭模态框
        closeModal.addEventListener('click', function() {
            modal.style.display = 'none';
        });

        // 点击模态框背景也关闭
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });

        // 加载旧消息功能
        loadOlderButton.addEventListener('click', async function() {

            if (pagination.loading || pagination.current_page >= pagination.last_page) {
                return;
            }

            pagination.loading = true;
            loadOlderButton.classList.add('loading');

            try {
                const nextPage = pagination.current_page + 1;
                const response = await fetchMessages(nextPage);
                let data = response.data
                //data.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
                // 添加消息到顶部
                data.forEach(message => addMessage(message, true));

                // 更新分页信息
                updatePaginationInfo(response);
            } catch (error) {
                console.error('加载消息失败:', error);
                loadOlderButton.classList.remove('loading');
            }
        });

        // 搜索功能
        // const searchInput = document.querySelector('.search-box input');
        // const searchButton = document.querySelector('.search-box button');
        //
        // searchButton.addEventListener('click', function() {
        //     const searchTerm = searchInput.value.toLowerCase();
        //     const messages = document.querySelectorAll('.message');
        //
        //     messages.forEach(message => {
        //         const content = message.querySelector('.message-bubble').textContent.toLowerCase();
        //         if (content.includes(searchTerm)) {
        //             message.style.backgroundColor = 'rgba(0, 132, 255, 0.1)';
        //             message.scrollIntoView({ behavior: 'smooth', block: 'center' });
        //         } else {
        //             message.style.backgroundColor = 'transparent';
        //         }
        //     });
        // });

        // 初始化加载消息
        fetchMessages(1).then(response => {
            // 添加所有消息
            let data = response.data
            data.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
            data.forEach(message => addMessage(message));

            // 更新分页信息
            updatePaginationInfo(response);

            // 滚动到底部
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        });
    });
</script>
</body>
</html>
