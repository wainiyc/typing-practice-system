-- =============================================================
-- 小学信息科技打字练习系统  数据库结构
-- MySQL 5.7+ / utf8mb4
-- 说明：本文件由 install.php 自动执行，也可手动导入 phpMyAdmin
-- =============================================================

SET NAMES utf8mb4;

-- ------------------------- 年级 -------------------------
CREATE TABLE IF NOT EXISTS `grades` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(20) NOT NULL COMMENT '年级名称，如 四年级',
  `code` TINYINT UNSIGNED NOT NULL COMMENT '年级代码，1-6，学号前两位',
  `sort` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_grade_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年级';

-- ------------------------- 班级 -------------------------
CREATE TABLE IF NOT EXISTS `classes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grade_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(20) NOT NULL COMMENT '班级名称，如 一班',
  `code` TINYINT UNSIGNED NOT NULL COMMENT '班级代码，1-9，学号第3-4位',
  `sort` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_grade_class` (`grade_id`, `code`),
  KEY `idx_grade` (`grade_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='班级';

-- ------------------------- 学生 -------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_no` CHAR(7) NOT NULL COMMENT '学号 年级2位+班级2位+顺序3位，终身不变',
  `name` VARCHAR(30) NOT NULL,
  `password` VARCHAR(20) NOT NULL COMMENT '6位数字密码，教师后台可查看',
  `grade_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `points` INT NOT NULL DEFAULT 0 COMMENT '总积分',
  `deleted_at` DATETIME DEFAULT NULL COMMENT '回收站删除时间',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_no` (`student_no`),
  KEY `idx_class` (`class_id`),
  KEY `idx_grade` (`grade_id`),
  KEY `idx_points` (`points`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学生';

-- ------------------------- 课程 -------------------------
CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grade_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(60) NOT NULL,
  `intro` VARCHAR(255) DEFAULT NULL,
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '0草稿 1已发布',
  `sort` INT NOT NULL DEFAULT 0,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_grade_status` (`grade_id`, `status`),
  KEY `idx_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='课程';

-- ------------------------- 课程字词行 -------------------------
CREATE TABLE IF NOT EXISTS `course_lines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `content` VARCHAR(60) NOT NULL COMMENT '纯汉字',
  `pinyin` VARCHAR(120) NOT NULL COMMENT '纯小写字母拼音，无空格',
  `sort` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_course` (`course_id`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='课程字词行';

-- ------------------------- 练习成绩 -------------------------
CREATE TABLE IF NOT EXISTS `practice_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `course_title` VARCHAR(60) NOT NULL COMMENT '课程名快照',
  `duration_ms` INT UNSIGNED NOT NULL COMMENT '用时毫秒',
  `chars` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '已输入字数',
  `correct_chars` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '正确字数',
  `is_pass` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_stu_course` (`student_id`, `course_id`, `duration_ms`),
  KEY `idx_course_time` (`course_id`, `duration_ms`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='练习成绩';

-- ------------------------- 积分流水 -------------------------
CREATE TABLE IF NOT EXISTS `point_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `delta` INT NOT NULL,
  `reason` VARCHAR(120) NOT NULL,
  `source` VARCHAR(20) NOT NULL DEFAULT 'system' COMMENT 'system 系统 admin 教师',
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `seen` TINYINT NOT NULL DEFAULT 0 COMMENT '教师调整的积分是否已在结算页提示过',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`, `created_at`),
  KEY `idx_seen` (`student_id`, `seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='积分流水';

-- ------------------------- 管理员 -------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(40) NOT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'password_hash',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='教师管理员';

-- ------------------------- 系统设置 -------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `skey` VARCHAR(50) NOT NULL,
  `svalue` TEXT,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统设置';

-- =============================================================
-- 初始数据：年级 1-6
-- =============================================================
INSERT INTO `grades` (`id`, `name`, `code`, `sort`) VALUES
(1, '一年级', 1, 1),
(2, '二年级', 2, 2),
(3, '三年级', 3, 3),
(4, '四年级', 4, 4),
(5, '五年级', 5, 5),
(6, '六年级', 6, 6);

-- 初始数据：每个年级 4 个班
INSERT INTO `classes` (`grade_id`, `name`, `code`, `sort`) VALUES
(1, '一班', 1, 1), (1, '二班', 2, 2), (1, '三班', 3, 3), (1, '四班', 4, 4),
(2, '一班', 1, 1), (2, '二班', 2, 2), (2, '三班', 3, 3), (2, '四班', 4, 4),
(3, '一班', 1, 1), (3, '二班', 2, 2), (3, '三班', 3, 3), (3, '四班', 4, 4),
(4, '一班', 1, 1), (4, '二班', 2, 2), (4, '三班', 3, 3), (4, '四班', 4, 4),
(5, '一班', 1, 1), (5, '二班', 2, 2), (5, '三班', 3, 3), (5, '四班', 4, 4),
(6, '一班', 1, 1), (6, '二班', 2, 2), (6, '三班', 3, 3), (6, '四班', 4, 4);

-- =============================================================
-- 初始数据：示例课程（可自由修改或删除）
-- =============================================================
INSERT INTO `courses` (`id`, `grade_id`, `title`, `intro`, `status`, `sort`, `created_at`) VALUES
(1, 1, '认识键盘', '认识键盘上的字母键和数字键，每行一个词，打完一行自动进入下一行。', 1, 1, NOW()),
(2, 2, '鼠标小练习', '练习与鼠标操作相关的常用词，手指放在键盘上，眼睛看屏幕。', 1, 1, NOW()),
(3, 3, '认识电脑', '电脑由哪些部分组成？一边打字一边记住它们。', 1, 1, NOW()),
(4, 3, '打字好习惯', '正确的坐姿和指法，是打字又快又准的秘密。', 1, 2, NOW()),
(5, 4, '走进网络世界', '上网要用到什么？一起来打一打这些词。', 1, 1, NOW()),
(6, 4, '账号与安全', '保护好自己的账号和密码，做文明上网的小网民。', 1, 2, NOW()),
(7, 5, '信息与数据', '文字、图片、声音、视频，都是信息的表现形式。', 1, 1, NOW()),
(8, 5, '多媒体世界', '一起认识动画、音乐和视频编辑的常用词。', 1, 2, NOW()),
(9, 6, '人工智能初探', '智能、算法、程序，看看机器是怎么学习的。', 1, 1, NOW()),
(10, 6, '编程思维', '顺序、循环、判断，程序设计的三块基石。', 1, 2, NOW());

INSERT INTO `course_lines` (`course_id`, `content`, `pinyin`, `sort`) VALUES
(1, '键盘', 'jianpan', 1),
(1, '字母', 'zimu', 2),
(1, '数字', 'shuzi', 3),
(1, '上排', 'shangpai', 4),
(1, '下排', 'xiapai', 5),
(2, '单击', 'danji', 1),
(2, '双击', 'shuangji', 2),
(2, '拖动', 'tuodong', 3),
(2, '右键', 'youjian', 4),
(2, '滚轮', 'gunlun', 5),
(3, '电脑', 'diannao', 1),
(3, '键盘', 'jianpan', 2),
(3, '鼠标', 'shubiao', 3),
(3, '显示器', 'xianshiqi', 4),
(3, '主机', 'zhuji', 5),
(4, '坐姿', 'zuozi', 1),
(4, '手指', 'shouzhi', 2),
(4, '空格', 'kongge', 3),
(4, '回车', 'huiche', 4),
(4, '退格', 'tuige', 5),
(5, '网络', 'wangluo', 1),
(5, '搜索', 'sousuo', 2),
(5, '浏览器', 'liulanqi', 3),
(5, '网址', 'wangzhi', 4),
(5, '安全', 'anquan', 5),
(6, '密码', 'mima', 1),
(6, '账号', 'zhanghao', 2),
(6, '登录', 'denglu', 3),
(6, '退出', 'tuichu', 4),
(6, '隐私', 'yinsi', 5),
(7, '数据', 'shuju', 1),
(7, '文字', 'wenzi', 2),
(7, '图片', 'tupian', 3),
(7, '声音', 'shengyin', 4),
(7, '视频', 'shipin', 5),
(8, '动画', 'donghua', 1),
(8, '音乐', 'yinyue', 2),
(8, '录音', 'luyin', 3),
(8, '播放', 'bofang', 4),
(8, '剪辑', 'jianji', 5),
(9, '智能', 'zhineng', 1),
(9, '算法', 'suanfa', 2),
(9, '程序', 'chengxu', 3),
(9, '机器人', 'jiqiren', 4),
(9, '学习', 'xuexi', 5),
(10, '顺序', 'shunxu', 1),
(10, '循环', 'xunhuan', 2),
(10, '判断', 'panduan', 3),
(10, '变量', 'bianliang', 4),
(10, '调试', 'tiaoshi', 5);

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('site_name', '信息科技打字练习系统'),
('notice', ''),
('installed_at', NOW());
