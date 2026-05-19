# 奖拍玩具机 - 在线拍奖游戏系统

> 一个基于 PHP + MySQL 的在线拍奖游戏平台，用户消耗金币拍灯锁定奖品，拍3次后获得最终奖品，支持实物发货与虚拟奖品兑换。

---

## 目录

- [游戏介绍与玩法](#游戏介绍与玩法)
- [系统功能](#系统功能)
- [项目结构](#项目结构)
- [安装部署](#安装部署)
- [音频资源替换](#音频资源替换)
- [数据库字典](#数据库字典)
- [作者与版权](#作者与版权)

---

## 游戏介绍与玩法

### 游戏介绍

奖拍玩具机是一款模拟线下"拍拍乐"玩具机的在线游戏。用户使用金币启动游戏，灯光在奖品格之间快速转动，用户按下"拍"按钮锁定当前灯光位置，连续拍3次，最终从锁定的3个奖品中随机获得一个。

**核心特色：**
- 🎯 **无空奖** — 所有格子均为真实奖品，拍3次锁定3个，最终必得其一
- 🎨 **二次元赛博风格** — 魅影紫主色调，霓虹灯效果
- 📱 **响应式设计** — 完美适配手机、平板、PC
- 🔊 **沉浸音效** — 转动/锁定/中奖均有专属音效（小女孩风格）

### 游戏玩法

1. **注册/登录** — 新用户注册即送金币（默认100金币）
2. **开始游戏** — 点击"开始拍拍"，消耗金币（默认50金币/次）
3. **拍灯锁定** — 灯光转动时点击"拍！"按钮，锁定当前奖品格（共3次）
4. **获得奖品** — 3次锁定后，系统随机从3个锁定奖品中发放1个
5. **兑换奖品** — 实物填写收货地址，虚拟奖品填写账号信息，提交兑换申请

---

## 系统功能

### 前端用户功能

| 功能 | 说明 |
|------|------|
| 用户注册/登录 | 支持用户名+密码注册，密码MD5加密存储 |
| 个人信息中心 | 查看余额、中奖记录、兑换记录、收货地址管理 |
| 金币充值 | 支持卡密充值，管理员可批量生成充值卡密 |
| 游戏界面 | 灯光转动动画、拍灯交互、中奖弹窗 |
| 地址管理 | 增删改查收货地址，支持设置默认地址 |
| 奖品兑换 | 实物填写地址，虚拟填写账号，提交兑换申请 |

### 后台管理功能

| 功能 | 说明 |
|------|------|
| 管理员登录 | 独立后台登录入口，默认账号 admin/admin |
| 仪表盘 | 统计用户数、充值金额、奖品兑换量、金币消耗 |
| 奖品管理 | 增删改查奖品，设置概率、库存、类型（实物/虚拟） |
| 用户管理 | 查看用户列表、充值/扣减金币、禁用/启用用户 |
| 兑换管理 | 处理兑换申请，填写物流单号，标记发货状态 |
| 卡密管理 | 批量生成金币充值卡密，查看使用状态 |
| 系统设置 | 修改网站名称、游戏消耗金币、灯光速度等参数 |

---

## 项目结构

```
127.0.0.1/
├── index.php              # 前端入口 - 游戏主界面
├── login.php              # 用户登录页
├── register.php           # 用户注册页
├── profile.php            # 个人中心（奖品兑换/地址管理/金币记录）
├── assets/
│   ├── css/
│   │   └── game.css      # 游戏界面样式（二次元赛博风格）
│   ├── js/
│   │   └── game.js       # 游戏核心JS（灯光转动/拍灯/中奖逻辑）
│   ├── sounds/            # 游戏音效（WAV格式）
│   │   ├── start.wav     # 游戏开始音
│   │   ├── spin.wav      # 灯光转动音（循环播放）
│   │   ├── lock.wav      # 锁定音（拍灯时）
│   │   └── win.wav       # 中奖音
│   └── images/           # 图片资源（如有）
├── api/
│   ├── game.php           # 游戏API（开始/拍灯/结算）
│   └── user.php           # 用户API（登录/注册/地址/兑换）
├── admin/                 # 后台管理模块
│   ├── index.php          # 后台入口/仪表盘
│   ├── login.php          # 后台登录页
│   ├── prizes.php         # 奖品管理
│   ├── users.php          # 用户管理
│   ├── exchange.php       # 兑换管理
│   ├── cdkey.php          # 卡密管理
│   ├── settings.php       # 系统设置
│   ├── admin.css          # 后台样式
│   └── logout.php         # 退出登录
├── includes/              # 公共模块
│   ├── config.php         # 数据库配置
│   ├── auth.php           # 登录验证/权限检查
│   └── functions.php     # 公共函数库
├── paipai/                # 核心业务逻辑（复用模块）
│   ├── *.php             # 各功能模块PHP文件
│   └── *.css            # 模块样式
├── uploads/               # 上传文件目录（奖品图片等）
├── database.sql           # 数据库结构初始化脚本
└── README.md             # 本文件
```

---

## 安装部署

### 环境要求

- PHP 7.0+
- MySQL 5.7+
- Web服务器（Apache/Nginx）

### 安装步骤

1. 将项目文件放到网站根目录
2. 创建 MySQL 数据库，导入 `database.sql`
3. 修改 `includes/config.php` 中的数据库连接信息
4. 访问 `http://你的域名/` 开始使用
5. 后台访问 `http://你的域名/admin/`，默认账号 `admin/admin`

---

## 音频资源替换

游戏音效位于 `assets/sounds/` 目录，共4个文件：

| 文件名 | 触发时机 | 建议风格 |
|--------|----------|----------|
| `start.wav` | 点击"开始拍拍"时 | 欢快上升音阶 |
| `spin.wav` | 灯光转动过程中（循环） | 轻快"咻咻"声 |
| `lock.wav` | 每次"拍"锁定灯位时 | 清脆"咔"一声 |
| `win.wav` | 中奖弹窗出现时 | 欢快和弦 🎉 |

### 替换方法

**方式一：直接替换文件（推荐）**

将自定义音频文件重命名为上述文件名，复制到 `assets/sounds/` 目录覆盖即可。

> ⚠️ 注意：当前代码引用的是 `.wav` 格式。如果使用 `.mp3` 格式，需同步修改 `index.php` 第182-193行的 `` 标签：
> ```html
> <!-- 改为 mp3 格式示例 -->
> <audio id="audio-spin" loop preload="auto">
>   <source src="assets/sounds/spin.mp3" type="audio/mpeg">
> </audio>
> ```

**方式二：重新生成默认音效**

项目根目录附有 `generate-sounds.js` 脚本，可重新生成默认小女孩风格音效：

```bash
node generate-sounds.js
```

生成文件将保存到 `assets/sounds/` 目录。

### 音频格式说明

- 当前默认使用 **WAV 格式**（无版权问题，无需解码库）
- 浏览器同时支持 MP3/WAV/OGG，选择一种格式保持一致即可
- 建议使用 **单声道、16bit、44100Hz** 规格，文件更小、加载更快

---

## 数据库字典

### pp_config — 系统配置表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| key | varchar(100) | 配置键名（唯一） |
| value | text | 配置值 |
| desc | varchar(255) | 配置说明 |
| updated_at | timestamp | 更新时间 |

**常用配置项：**

| key | 默认值 | 说明 |
|-----|--------|------|
| site_name | 奖拍玩具机 | 网站名称 |
| site_desc | 拍3选1，无空奖！ | 网站描述 |
| register_coins | 100 | 注册赠送金币数 |
| game_cost | 50 | 每次游戏消耗金币 |
| grid_count | 9 | 格子数量（建议9或12） |
| light_speed_ms | 120 | 灯光初始移动间隔(ms) |
| admin_username | admin | 管理员账号 |
| admin_password | md5(admin) | 管理员密码（MD5） |

---

### pp_users — 用户表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| username | varchar(50) | 用户名（唯一） |
| password | varchar(64) | 密码（MD5加密） |
| nickname | varchar(50) | 昵称 |
| avatar | varchar(255) | 头像URL |
| coins | int(11) | 金币余额 |
| total_wins | int(11) | 累计中奖次数 |
| status | tinyint(1) | 状态：1正常 0禁用 |
| created_at | datetime | 注册时间 |
| updated_at | datetime | 更新时间 |

---

### pp_prizes — 奖品表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| name | varchar(100) | 奖品名称 |
| image | varchar(255) | 奖品图片URL |
| type | tinyint(1) | 类型：1实物 2虚拟 |
| probability | decimal(5,2) | 概率（百分比，总和建议100） |
| stock | int(11) | 库存（-1表示无限） |
| value | varchar(255) | 虚拟奖品说明（如"面值50元"） |
| sort | int(11) | 排序权重 |
| status | tinyint(1) | 状态：1启用 0禁用 |
| created_at | datetime | 创建时间 |

---

### pp_game_records — 游戏记录表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| user_id | int(11) | 用户ID |
| cost_coins | int(11) | 消耗金币数 |
| session_token | varchar(64) | 游戏会话token |
| locked_prizes | varchar(255) | 锁定的奖品ID（逗号分隔） |
| final_prize_id | int(11) | 最终获得奖品ID |
| status | tinyint(1) | 0进行中 1已完成 2已兑换 |
| created_at | datetime | 创建时间 |
| finished_at | datetime | 完成时间 |

---

### pp_coin_logs — 金币流水表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| user_id | int(11) | 用户ID |
| type | tinyint(1) | 类型：1充值 2消费 3注册赠送 4卡密充值 |
| amount | int(11) | 变动金额（正增负减） |
| balance | int(11) | 变动后余额 |
| remark | varchar(255) | 备注说明 |
| created_at | datetime | 创建时间 |

---

### pp_cdkeys — 金币卡密表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| cdkey | varchar(32) | 卡密串（唯一） |
| coins | int(11) | 面值金币数 |
| status | tinyint(1) | 0未使用 1已使用 |
| used_by | int(11) | 使用者用户ID |
| used_at | datetime | 使用时间 |
| created_at | datetime | 创建时间 |
| batch | varchar(50) | 批次标识 |

---

### pp_exchange_records — 兑换记录表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| user_id | int(11) | 用户ID |
| game_record_id | int(11) | 关联游戏记录ID |
| prize_id | int(11) | 奖品ID |
| prize_name | varchar(100) | 奖品名称（快照） |
| prize_type | tinyint(1) | 1实物 2虚拟 |
| status | tinyint(1) | 0待处理 1已发货 2已完成 |
| realname | varchar(50) | 收件人姓名（实物） |
| phone | varchar(20) | 手机号（实物） |
| province | varchar(50) | 省份（实物） |
| city | varchar(50) | 城市（实物） |
| district | varchar(50) | 区县（实物） |
| address | varchar(255) | 详细地址（实物） |
| remark | varchar(255) | 虚拟奖品账号信息 |
| tracking_no | varchar(100) | 物流单号 |
| admin_remark | varchar(255) | 管理员备注 |
| created_at | datetime | 申请时间 |
| updated_at | datetime | 更新时间 |

---

### pp_addresses — 用户收货地址表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | int(11) | 主键 |
| user_id | int(11) | 用户ID |
| realname | varchar(50) | 收件人姓名 |
| phone | varchar(20) | 手机号 |
| province | varchar(50) | 省份 |
| city | varchar(50) | 城市 |
| district | varchar(50) | 区县 |
| address | varchar(255) | 详细地址 |
| is_default | tinyint(1) | 是否默认：1是 0否 |
| created_at | datetime | 创建时间 |
| updated_at | datetime | 更新时间 |

---

## 作者与版权

### 作者

本程序由 **沧州虎王科技** 开发团队开发。

### 版权声明

- 本程序仅供学习、研究及合法商业用途使用
- 禁止将本程序用于任何违法用途
- 未经作者书面许可，不得公开传播、销售本程序源码

### 法律合规

本程序严格遵守《中华人民共和国网络安全法》《中华人民共和国数据安全法》《中华人民共和国个人信息保护法》等法律法规，承诺：

1. **用户隐私保护** — 用户密码采用 MD5 加密存储，不明文保存；用户个人信息仅用于奖品兑换，不向第三方泄露
2. **内容合规** — 奖品内容真实有效，不设置虚假中奖概率，不进行欺诈性营销
3. **金币管理** — 金币仅作为平台内游戏积分使用，不代表现实货币，不提供反向兑换现实货币功能
4. **数据安全** — 用户数据定期备份，防止数据丢失泄露
5. **未成年人保护** — 建议设置每日游戏次数/金币消耗上限，引导理性娱乐

---

*最后更新：2026年5月*
