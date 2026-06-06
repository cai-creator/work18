# Tinyhttpd 完整项目学习教程


## 一、项目概述

Tinyhttpd 是一个超轻量级的 HTTP 服务器，由 J. David Blackstone 于 1999 年在德克萨斯大学阿灵顿分校的网络课程中编写，目的是帮助学生理解 HTTP 协议、Socket 编程和 UNIX 系统调用的基本原理。

整个项目的代码只有 500 行左右（包括注释），但麻雀虽小五脏俱全——它支持静态文件服务、CGI 动态脚本执行、多线程并发处理等 Web 服务器的核心功能。虽然这个项目不能用于生产环境，但对于希望学习网络编程和服务器底层原理的初学者来说，它是一个绝佳的入门级实践项目。

源代码可以从 SourceForge 获取：https://sourceforge.net/projects/tinyhttpd/，GitHub 上也有镜像仓库：https://github.com/EZLippi/Tinyhttpd。


## 二、环境搭建与编译运行

### 2.1 环境准备

Tinyhttpd 最初是为 Solaris 操作系统编写的，需要在 Linux 环境下进行一些适配修改才能在 gcc 下正常编译运行。

**准备工作：**
- 操作系统：Linux（本文以 Ubuntu 20.04/22.04 为例）
- 编译器：gcc
- Perl 解释器（用于运行示例 CGI 脚本）

### 2.2 下载源代码

```bash
git clone https://github.com/EZLippi/Tinyhttpd.git
cd Tinyhttpd
```

项目目录结构如下：
- `httpd.c`：主程序源代码
- `simpleclient.c`：简易客户端程序
- `htdocs/`：Web 根目录，存放静态网页和 CGI 脚本
- `Makefile`：编译配置文件

### 2.3 Linux 环境下的代码修改

由于原代码是为 Solaris 编写的，在 Linux 下编译需要做以下修改：

**修改 httpd.c 文件：**
1. 注释掉 `#include <pthread.h>` 这一行（Linux 下 pthread 是标准库，实际上不注释也能编译，但按原说明操作即可）
2. 注释掉定义 `newthread` 变量的行
3. 注释掉 `pthread_create()` 相关的两行
4. 取消注释 `accept_request(client_sock);` 这一行，使服务器改为单线程模式运行（或保留多线程版本继续使用 pthread）

**修改 Makefile：**
- 删除 `-lsocket` 编译选项，因为 Linux 下 socket 函数在 libc 中已默认包含
- 将编译命令行改为：`gcc -g -W -Wall -o $@ $< $(LIBS)`

**修改 CGI 脚本路径（以 color.cgi 为例）：**
```perl
# 将第一行从 #!/usr/local/bin/perl -Tw 改为：
#!/usr/bin/perl -Tw
```
也就是将 Perl 解释器路径改为系统实际的安装路径，否则 CGI 无法运行。

### 2.4 编译与运行

```bash
make
sudo ./httpd
```

如果编译时遇到 `simpleclient.c` 的编译错误，需要在 `simpleclient.c` 的头文件中添加 `#include <stdlib.h>` 来解决。

运行后服务器会打印类似 `httpd running on port XXXX` 的信息。需要注意的是，如果使用 1024 以下的端口号（如 80），需要 root 权限；普通用户可以修改 `httpd.c` 中 main 函数的端口号（如改为 8080）来避免权限问题。

### 2.5 测试访问

启动服务器后，打开浏览器访问 `http://localhost:端口号`（端口号以运行时的输出为准），应该能看到示例页面。

也可以使用命令行工具测试：

```bash
# 使用 curl 测试
curl http://localhost:4000/index.html

# 使用 nc 测试，手动发送 HTTP 请求
nc 127.0.0.1 4000
GET /index.html HTTP/1.1
```

### 2.6 常见问题及解决方案

| 问题 | 原因 | 解决方案 |
|------|------|----------|
| `bind: permission denied` | 使用了 1024 以下的端口 | 改用 1024 以上的端口号 |
| `cannot find -lsocket` | Linux 下无此独立库 | 从 Makefile 中删除 `-lsocket` |
| `perl-CGI: Unable to locate package` | Ubuntu 中 perl-cgi 包名不同 | 安装 `libcgi-pm-perl` |
| CGI 不显示正确结果 | CGI 脚本第一行 Perl 路径错误 | 将路径改为 `#!/usr/bin/perl -Tw` |


## 三、核心模块功能说明

Tinyhttpd 的核心函数及作用如下表所示：

| 函数名 | 功能说明 |
|--------|----------|
| `main()` | 程序入口，启动服务器，进入无限循环等待客户端连接 |
| `startup()` | 创建 socket、绑定端口、开始监听，返回监听套接字 |
| `accept_request()` | 处理每个客户端请求（在线程中执行），解析 HTTP 请求，根据请求类型分发处理 |
| `execute_cgi()` | 执行 CGI 脚本，通过 fork 创建子进程，使用管道在父子进程间传递数据 |
| `serve_file()` | 提供静态文件服务，将文件内容返回给客户端 |
| `get_line()` | 从 socket 中读取一行 HTTP 报文，处理 CR/LF 换行符 |
| `headers()` | 构造并发送 HTTP 响应头部 |
| `cat()` | 读取文件内容并写入 socket |
| `not_found()` | 返回 404 错误响应 |
| `bad_request()` | 返回 400 错误响应 |
| `unimplemented()` | 返回 501 错误响应（方法未实现） |
| `error_die()` | 输出错误信息并退出程序 |

### 3.1 main 函数

`main` 函数是整个服务器的入口点，负责初始化服务器并进入事件循环。

```c
int main(void) {
    int server_sock = -1;
    u_short port = 0;
    int client_sock = -1;
    struct sockaddr_in client_name;
    int client_name_len = sizeof(client_name);
    pthread_t newthread;
    
    server_sock = startup(&port);  // 初始化服务器，绑定端口
    printf("httpd running on port %d\n", port);
    
    while (1) {
        // 阻塞等待客户端连接
        client_sock = accept(server_sock, (struct sockaddr *)&client_name, &client_name_len);
        if (client_sock == -1)
            error_die("accept");
        // 为每个客户端创建一个新线程处理请求
        if (pthread_create(&newthread, NULL, (void *)accept_request, (void *)client_sock) != 0)
            perror("pthread_create");
    }
    close(server_sock);
    return 0;
}
```

**关键点解析：**
- `startup(&port)` 完成了 socket 创建、bind、listen 三步操作，port 用指针传入以便获取系统分配的端口号
- `accept()` 是阻塞调用，在无客户端连接时会一直等待
- 每个客户端连接都会创建一个独立的线程来处理，主线程继续等待新的连接——这是经典的“每连接每线程”并发模型

### 3.2 startup 函数

`startup` 函数实现了经典的 TCP 服务器初始化流程。

**关键代码片段：**

```c
int startup(u_short *port) {
    int httpd = 0;
    struct sockaddr_in name;
    
    // 1. 创建 TCP socket
    httpd = socket(PF_INET, SOCK_STREAM, 0);
    
    // 2. 绑定地址
    name.sin_family = AF_INET;
    name.sin_port = htons(*port);
    name.sin_addr.s_addr = htonl(INADDR_ANY);  // 监听所有网络接口
    if (bind(httpd, (struct sockaddr *)&name, sizeof(name)) < 0)
        error_die("bind");
    
    // 3. 如果端口为 0，获取系统随机分配的端口号
    if (*port == 0) {
        int namelen = sizeof(name);
        if (getsockname(httpd, (struct sockaddr *)&name, &namelen) == -1)
            error_die("getsockname");
        *port = ntohs(name.sin_port);
    }
    
    // 4. 开始监听，允许最多 5 个等待连接
    if (listen(httpd, 5) < 0)
        error_die("listen");
    
    return httpd;
}
```

**关键点解析：**
- `socket(PF_INET, SOCK_STREAM, 0)` 创建一个 IPv4 的 TCP 套接字
- `htons()` 和 `htonl()` 用于将主机字节序转换为网络字节序
- `INADDR_ANY` 表示监听本机所有网络接口的 IP 地址
- `listen(httpd, 5)` 中的第二个参数 5 是等待连接队列的最大长度
- 如果传入的 port 为 0，系统会自动分配一个空闲端口，并通过 `getsockname()` 获取该端口号

### 3.3 get_line 函数

`get_line` 函数负责从 socket 中读取一行 HTTP 报文，是 HTTP 协议解析的基础。

```c
int get_line(int sock, char *buf, int size) {
    int i = 0;
    char c = '\0';
    int n;
    
    while ((i < size - 1) && (c != '\n')) {
        n = recv(sock, &c, 1, 0);
        if (n > 0) {
            if (c == '\r') {
                // 预读下一个字符，判断是否是 \n
                n = recv(sock, &c, 1, MSG_PEEK);
                if ((n > 0) && (c == '\n'))
                    recv(sock, &c, 1, 0);
                else
                    c = '\n';
            }
            buf[i] = c;
            i++;
        } else {
            c = '\n';
        }
    }
    buf[i] = '\0';
    return i;
}
```

**关键点解析：**
- 该函数将 CR、CRLF 和 LF 三种行结束符统一规范化为 `\n`，这是为了兼容不同系统或客户端可能使用的不同换行风格
- 使用 `recv` 的 `MSG_PEEK` 标志可以“偷看”下一个字符而不将其从缓冲区中移除，用于判断 CR 后面是否跟着 LF
- 每次只读取一个字节，效率较低，但代码逻辑清晰，适合教学目的

### 3.4 accept_request 函数——请求解析与分发

`accept_request` 是 Tinyhttpd 中逻辑最核心的函数，负责解析 HTTP 请求并分发到对应的处理路径。

```c
void accept_request(int client) {
    char buf[1024];
    int numchars;
    char method[255];
    char url[255];
    char path[512];
    size_t i, j;
    struct stat st;
    int cgi = 0;          // 是否执行 CGI（动态内容）
    char *query_string = NULL;
    
    // 1. 读取请求的第一行（请求行）
    numchars = get_line(client, buf, sizeof(buf));
    i = 0; j = 0;
    while (!ISspace(buf[i]) && (i < sizeof(method) - 1)) {
        method[i] = buf[i];
        i++;
    }
    method[i] = '\0';
    
    // 2. 提取 URL
    while (ISspace(buf[i])) i++;
    while (!ISspace(buf[i]) && (i < sizeof(url) - 1)) {
        url[j] = buf[i];
        i++; j++;
    }
    url[j] = '\0';
    
    // 3. 判断是否为 GET 方法，并检查是否带有参数（? 后面的内容）
    if (strcasecmp(method, "GET") == 0) {
        query_string = url;
        while ((*query_string != '?') && (*query_string != '\0'))
            query_string++;
        if (*query_string == '?') {
            cgi = 1;
            *query_string = '\0';
            query_string++;
        }
    }
    
    // 4. 判断是否为 POST 方法
    else if (strcasecmp(method, "POST") == 0) {
        cgi = 1;
    }
    
    // 5. 构建文件路径（默认根目录为 htdocs）
    sprintf(path, "htdocs%s", url);
    if (path[strlen(path) - 1] == '/')
        strcat(path, "index.html");
    
    // 6. 检查文件是否存在
    if (stat(path, &st) == -1) {
        // 文件不存在，读取并丢弃剩余的 HTTP 头部
        while ((numchars > 0) && strcmp("\n", buf))
            numchars = get_line(client, buf, sizeof(buf));
        not_found(client);  // 返回 404
    } else {
        // 文件存在，检查是否是可执行文件（CGI 脚本）
        if ((st.st_mode & S_IXUSR) || (st.st_mode & S_IXGRP) || (st.st_mode & S_IXOTH))
            cgi = 1;
        if (!cgi)
            serve_file(client, path);
        else
            execute_cgi(client, path, method, query_string);
    }
    
    close(client);
}
```

**关键点解析：**
- 请求方法判断：只支持 GET 和 POST 两种方法
- URL 解析：从请求行中提取 URL，并判断 GET 请求中是否包含 `?` 分隔的参数
- CGI 触发条件有三种情况：
  1. GET 请求且 URL 中包含 `?`（表示带参数的动态请求）
  2. POST 请求（通常用于表单提交）
  3. 请求的文件具有可执行权限（如 `.cgi` 文件）
- 静态文件服务通过 `serve_file()` 函数实现，动态内容通过 `execute_cgi()` 实现
- 对于不存在的文件，需要先读取并丢弃剩余的 HTTP 头部信息，再返回 404

### 3.5 serve_file 函数——静态文件服务

```c
void serve_file(int client, const char *filename) {
    FILE *resource = NULL;
    int numchars = 1;
    char buf[1024];
    
    // 读取并丢弃剩余的 HTTP 头部信息
    while ((numchars > 0) && strcmp("\n", buf))
        numchars = get_line(client, buf, sizeof(buf));
    
    // 打开请求的文件
    resource = fopen(filename, "r");
    if (resource == NULL)
        not_found(client);
    else {
        // 发送 HTTP 响应头部
        headers(client, filename);
        // 发送文件内容
        cat(client, resource);
    }
    fclose(resource);
}
```

### 3.6 execute_cgi 函数——CGI 动态内容执行

`execute_cgi` 是 Tinyhttpd 中最复杂的一个函数，涉及进程创建、管道通信和环境变量设置等知识。

```c
void execute_cgi(int client, const char *path, const char *method, const char *query_string) {
    int cgi_output[2];  // 子进程 → 父进程的管道
    int cgi_input[2];   // 父进程 → 子进程的管道
    pid_t pid;
    int status;
    int i;
    char c;
    int numchars = 1;
    char buf[1024];
    int content_length = -1;
    
    // 1. 读取 HTTP 头部，获取 Content-Length（POST 请求需要）
    if (strcasecmp(method, "GET") == 0) {
        while ((numchars > 0) && strcmp("\n", buf))
            numchars = get_line(client, buf, sizeof(buf));
    } else {  // POST 方法
        numchars = get_line(client, buf, sizeof(buf));
        while ((numchars > 0) && strcmp("\n", buf)) {
            buf[15] = '\0';
            if (strcasecmp(buf, "Content-Length:") == 0)
                content_length = atoi(&(buf[16]));
            numchars = get_line(client, buf, sizeof(buf));
        }
        if (content_length == -1) {
            bad_request(client);
            return;
        }
    }
    
    // 2. 创建两个管道用于父子进程通信
    if (pipe(cgi_output) < 0) {
        cannot_execute(client);
        return;
    }
    if (pipe(cgi_input) < 0) {
        cannot_execute(client);
        return;
    }
    
    // 3. fork 子进程
    if ((pid = fork()) < 0) {
        cannot_execute(client);
        return;
    }
    
    if (pid == 0) {  // 子进程
        // 3.1 设置环境变量
        char meth_env[255];
        char query_env[255];
        char length_env[255];
        
        sprintf(meth_env, "REQUEST_METHOD=%s", method);
        putenv(meth_env);
        
        if (strcasecmp(method, "GET") == 0) {
            sprintf(query_env, "QUERY_STRING=%s", query_string);
            putenv(query_env);
        } else {
            sprintf(length_env, "CONTENT_LENGTH=%d", content_length);
            putenv(length_env);
        }
        
        // 3.2 重定向标准输入和输出到管道
        dup2(cgi_output[1], 1);  // 标准输出 → 管道写端
        dup2(cgi_input[0], 0);   // 标准输入 → 管道读端
        
        // 3.3 关闭不需要的管道端
        close(cgi_output[0]);
        close(cgi_input[1]);
        
        // 3.4 执行 CGI 脚本
        execl(path, path, NULL);
        exit(0);
    } else {  // 父进程
        // 4.1 关闭不需要的管道端
        close(cgi_output[1]);
        close(cgi_input[0]);
        
        // 4.2 如果是 POST 请求，将请求体数据写入子进程的标准输入
        if (strcasecmp(method, "POST") == 0) {
            for (i = 0; i < content_length; i++) {
                recv(client, &c, 1, 0);
                write(cgi_input[1], &c, 1);
            }
        }
        
        // 4.3 读取子进程的输出并发送给客户端
        while (read(cgi_output[0], &c, 1) > 0)
            send(client, &c, 1, 0);
        
        // 4.4 关闭管道
        close(cgi_output[0]);
        close(cgi_input[1]);
        
        // 4.5 等待子进程结束
        waitpid(pid, &status, 0);
    }
}
```

**CGI 执行的关键流程：**

![CGI 执行流程示意图]

图中展示了 CGI 执行过程中父子进程与管道之间的协作关系：
- 父进程将客户端传来的 POST 数据通过 `cgi_input` 管道写入子进程
- 子进程执行 CGI 脚本，输出通过 `cgi_output` 管道传回父进程
- 父进程从管道读取 CGI 输出并转发给客户端


## 四、关键函数调用关系与数据流分析

### 4.1 整体调用关系图

```
main
  │
  ├── startup(&port)
  │      ├── socket()      # 创建套接字
  │      ├── bind()        # 绑定地址
  │      ├── getsockname() # 获取实际端口（若 port=0）
  │      └── listen()      # 开始监听
  │
  └── while(1)
         ├── accept()                      # 等待客户端连接
         └── pthread_create()              # 创建新线程
                └── accept_request(client)
                       ├── get_line()      # 读取请求行
                       ├── 解析 method 和 url
                       ├── stat()          # 检查文件存在性
                       │
                       ├── [静态文件] → serve_file(client, path)
                       │          ├── get_line()    # 跳过剩余头部
                       │          ├── headers()     # 发送响应头
                       │          └── cat()         # 发送文件内容
                       │
                       └── [动态内容] → execute_cgi(client, path, method, query_string)
                                  ├── get_line()            # 读取头部（获取 Content-Length）
                                  ├── pipe() × 2            # 创建两个管道
                                  ├── fork()                # 创建子进程
                                  │    └── [子进程]
                                  │           ├── putenv()  # 设置环境变量
                                  │           ├── dup2()    # 重定向 STDIN/STDOUT 到管道
                                  │           └── execl()   # 执行 CGI 脚本
                                  └── [父进程]
                                         ├── recv()/write()  # POST 数据写入子进程
                                         ├── read()/send()   # 读取 CGI 输出并发送给客户端
                                         └── waitpid()       # 等待子进程结束
```

### 4.2 数据流分析

**静态文件请求（如 GET /index.html）的数据流向：**

1. 客户端发送 HTTP 请求 → TCP Socket → 服务器接收
2. `get_line()` 逐行解析请求头
3. `serve_file()` 打开本地文件
4. `headers()` 构造响应头（Content-Type、Server 等）→ send() → 客户端
5. `cat()` 读取文件内容 → send() → 客户端

**CGI 请求（如 GET /color.cgi?red=255）的数据流向：**

1. 客户端发送请求 → TCP Socket → 服务器
2. `execute_cgi()` 解析 GET 请求中的 query string
3. 子进程通过 `dup2()` 重定向标准输出到管道 cgi_output
4. CGI 脚本执行，输出到标准输出 → 写入 cgi_output[1]
5. 父进程从 cgi_output[0] 读取 → send() → 客户端

**POST CGI 请求的数据流向更为复杂：**

1. 客户端发送 POST 请求（包含请求体）→ TCP Socket
2. 父进程从请求头中读取 Content-Length，确定请求体大小
3. `fork()` 创建子进程
4. 父进程：`recv()` 读取请求体 → 写入 cgi_input[1] 管道
5. 子进程：标准输入被重定向到 cgi_input[0] → CGI 脚本通过 `stdin` 读取 POST 数据
6. CGI 脚本输出 → 标准输出 → cgi_output[1] → 父进程从 cgi_output[0] 读取 → send() 给客户端

### 4.3 各模块的关键数据交换方式

| 模块间通信 | 数据交换方式 | 涉及的函数/技术 |
|-----------|-------------|----------------|
| 客户端 ↔ 服务器 | TCP Socket | `accept()`、`recv()`、`send()` |
| 父进程 ↔ 子进程（CGI） | 管道（pipe） | `pipe()`、`dup2()`、`read()`、`write()` |
| 进程 → 环境变量 | 环境变量传递 | `putenv()` |
| 服务器 → 静态文件 | 文件 I/O | `fopen()`、`fgets()`、`fclose()` |
| 主线程 ↔ 工作线程 | 线程创建 | `pthread_create()` |


## 五、架构设计与性能改进思考题

### 思考题一：每连接每线程模型的弊端

Tinyhttpd 采用“每连接每线程”的并发模型——每个客户端连接都会创建一个新线程来处理。这种设计有什么潜在问题？如果是您来优化，会采用什么样的替代方案？


### 思考题二：静态文件服务的内存效率

当前 `cat()` 函数使用 `fgets()` 逐行读取文件并通过 `send()` 逐行发送，这种实现方式的效率如何？如果需要支持大文件传输（如视频文件），应该做哪些改进？


### 思考题三：进程创建开销与预生成机制

每次执行 CGI 脚本时，Tinyhttpd 都会调用 `fork()` 创建一个新子进程。在生产环境中，如果大量动态请求频繁到达，反复创建进程会带来显著的性能开销。请思考以下问题：

1. 如何设计一个进程池或线程池来复用 CGI 执行进程？
2. FastCGI 协议的设计思想是什么？它如何解决传统 CGI 反复创建进程的性能问题？
3. 在 Tinyhttpd 当前的架构上，能否在不大幅重构的前提下引入进程复用机制？
