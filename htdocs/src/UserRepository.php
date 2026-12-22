<?php
namespace App\Repository;

class UserRepository
//usersテーブルのDB操作クラス
{
    public function __construct(private \PDO $dbh) {}

    /** メールアドレスでユーザーを1件取得(無ければnull) */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->dbh->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->bindValue(':email', $email, \PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }

    /** 指定の分数以内のログイン失敗回数(メールアドレス別・IP別) */
    public function countRecentFailures(string $email, string $ip, int $minutes): array
    {
        $stmt = $this->dbh->prepare(
            "SELECT COUNT(*) FILTER (WHERE email = :email) AS by_email,
                    COUNT(*) FILTER (WHERE ip = :ip) AS by_ip
             FROM login_attempts
             WHERE attempted_at > CURRENT_TIMESTAMP - make_interval(mins => :min)
               AND (email = :email2 OR ip = :ip2)");
        $stmt->bindValue(':email', $email, \PDO::PARAM_STR);
        $stmt->bindValue(':email2', $email, \PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
        $stmt->bindValue(':ip2', $ip, \PDO::PARAM_STR);
        $stmt->bindValue(':min', $minutes, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ['email' => (int)$row['by_email'], 'ip' => (int)$row['by_ip']];
    }

    /** ログイン失敗を記録(古い記録はついでに削除してテーブルが膨らまないようにする) */
    public function recordFailure(string $email, string $ip): void
    {
        $this->dbh->exec("DELETE FROM login_attempts WHERE attempted_at < CURRENT_TIMESTAMP - INTERVAL '1 day'");
        $stmt = $this->dbh->prepare('INSERT INTO login_attempts (email, ip) VALUES (:email, :ip)');
        $stmt->bindValue(':email', $email, \PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
        $stmt->execute();
    }

    /** ログイン成功時にそのメールアドレスの失敗記録を消す */
    public function clearFailures(string $email): void
    {
        $stmt = $this->dbh->prepare('DELETE FROM login_attempts WHERE email = :email');
        $stmt->bindValue(':email', $email, \PDO::PARAM_STR);
        $stmt->execute();
    }

    /** ユーザーを登録して新しいIDを返す(パスワードはハッシュ化済みを渡す) */
    public function create(string $email, string $passwordHash): int
    {
        $stmt = $this->dbh->prepare('INSERT INTO users (email, password_hash) VALUES (:email, :hash) RETURNING id');
        $stmt->bindValue(':email', $email, \PDO::PARAM_STR);
        $stmt->bindValue(':hash', $passwordHash, \PDO::PARAM_STR);
        $stmt->execute();
        return (int)$stmt->fetchColumn(); //RETURNING idで登録したIDを受け取る
    }
}
