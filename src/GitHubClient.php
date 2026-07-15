<?php

declare(strict_types=1);

class GitHubClient
{
    private $token;

    public function __construct($token = null)
    {
        $this->token = $token;
    }

    public function createBranch(string $repo, string $branchName): array
    {
        $repoInfo = $this->request('GET', "/repos/{$repo}");
        $defaultBranch = $repoInfo['default_branch'] ?? 'main';
        $branch = $this->request('GET', "/repos/{$repo}/branches/{$defaultBranch}");
        $sha = $branch['commit']['sha'] ?? null;

        if (!$sha) {
            throw new RuntimeException('Unable to locate default branch SHA.');
        }

        return $this->request('POST', "/repos/{$repo}/git/refs", [
            'ref' => 'refs/heads/' . $branchName,
            'sha' => $sha,
        ]);
    }

    public function recentCommits(string $repo, string $branchName, int $limit = 20, $since = null): array
    {
        $path = "/repos/{$repo}/commits?sha=" . rawurlencode($branchName) . '&per_page=' . $limit;
        if ($since) {
            $path .= '&since=' . rawurlencode(gmdate('c', strtotime($since)));
        }

        return $this->request('GET', $path);
    }

    private function request(string $method, string $path, $payload = null): array
    {
        $ch = curl_init('https://api.github.com' . $path);
        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: ProjectsTracker-LAMP',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('GitHub request failed: ' . $error);
        }

        $data = json_decode((string)$body, true);
        if ($status >= 400) {
            $message = isset($data['message']) ? $data['message'] : 'GitHub API error';
            if ($status === 404) {
                $message .= '. Check that the application GitHub Repo is owner/repo, the repo exists, and your linked GitHub token can access it.';
            }
            throw new RuntimeException($message);
        }

        return is_array($data) ? $data : [];
    }
}

