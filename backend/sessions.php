<?php
// Keeps staff logins in the database, because Vercel may answer each visit from a different computer.
class DatabaseSessions implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    // The id is a secret, so only a scrambled copy is stored
    private function key(string $id): string { return hash('sha256', $id); }

    public function read(string $id): string {
        $find = database()->prepare('SELECT data FROM sessions WHERE id = ? AND at > ?');
        $find->execute([$this->key($id), time() - 7200]);
        return base64_decode((string) $find->fetchColumn());
    }
    public function write(string $id, string $data): bool {
        return database()->prepare('INSERT INTO sessions (id, data, at) VALUES (?, ?, ?) ON CONFLICT (id) DO UPDATE SET data = excluded.data, at = excluded.at')
            ->execute([$this->key($id), base64_encode($data), time()]);
    }
    public function destroy(string $id): bool {
        return database()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$this->key($id)]);
    }
    public function gc(int $seconds): int|false {
        $old = database()->prepare('DELETE FROM sessions WHERE at < ?');
        $old->execute([time() - 7200]);
        return $old->rowCount();
    }
}
