# 勤怠管理アプリ

## 環境構築
**Dockerビルド**
1. `git clone git@github.com:kannkyou/attendance-management.git`
2. DockerDesktopアプリを立ち上げる
3. `docker compose up -d --build`

**Laravel環境構築**
1. `docker compose exec php bash`
2. `composer install`
3. 「.env.example」ファイルを 「.env」ファイルに命名を変更。または、新しく.envファイルを作成
4. アプリケーションキーの作成
``` bash
php artisan key:generate
```
5. マイグレーションとシーディングの実行
``` bash
php artisan migrate:fresh --seed
```

## 機能一覧

### 一般ユーザー

- 会員登録  
  http://localhost/register

- ログイン  
  http://localhost/login

- 勤怠打刻  
  http://localhost/attendance

- 勤怠一覧表示  
  http://localhost/attendance/list

- 勤怠詳細 / 修正申請  
  http://localhost/attendance/detail/{date}

- 申請一覧  
  http://localhost/correction_request/list


### 管理者

- 管理者ログイン  
  http://localhost/admin/login

- 日別勤怠一覧  
  http://localhost/admin/attendance/list

- スタッフ一覧  
  http://localhost/admin/staff/list

- スタッフ別勤怠一覧  
  http://localhost/admin/attendance/staff/{user_id}

- 修正申請一覧  
  http://localhost/admin/correction_request/list

- 修正申請詳細 / 承認  
  http://localhost/admin/correction_request/{request_id}

## 使用技術(実行環境)
- PHP 8.2.30 
- Laravel 10.50.2
- MySQL 8.0.26

## ER図
<img width="701" height="651" alt="attendance drawio" src="https://github.com/user-attachments/assets/aa3365b0-e5c1-419f-b8b2-591d0d96cd39" />


## URL
- 開発環境：http://localhost/
- phpMyAdmin:http://localhost:8080/

## 注意事項
初期管理者アカウントは
database/seeders/AdminUserSeeder.php
で作成しています。メールアドレスやパスワードはそちらを参照ください。
