<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Git;

use App\Domain\VO\NotesDirVO;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\RuntimeException as ProcessRuntimeException;
use Symfony\Component\Process\Process;

final readonly class GitNotesRepository
{
    private const string GIT_USER_NAME = 'cl-notes web';
    private const string GIT_USER_EMAIL = 'web@cl-notes.local';
    private const array GIT_ENV_TO_UNSET = [
        'GIT_DIR',
        'GIT_WORK_TREE',
        'GIT_IMPLICIT_WORK_TREE',
        'GIT_INDEX_FILE',
        'GIT_COMMON_DIR',
        'GIT_OBJECT_DIRECTORY',
        'GIT_ALTERNATE_OBJECT_DIRECTORIES',
        'GIT_QUARANTINE_PATH',
        'GIT_NAMESPACE',
        'GIT_GRAFT_FILE',
        'GIT_SHALLOW_FILE',
        'GIT_REPLACE_REF_BASE',
        'GIT_NO_REPLACE_OBJECTS',
        'GIT_PREFIX',
        'GIT_CEILING_DIRECTORIES',
        'GIT_DISCOVERY_ACROSS_FILESYSTEM',
        'GIT_CONFIG',
        'GIT_CONFIG_GLOBAL',
        'GIT_CONFIG_SYSTEM',
        'GIT_CONFIG_NOSYSTEM',
        'GIT_CONFIG_PARAMETERS',
        'GIT_CONFIG_COUNT',
        'GIT_LITERAL_PATHSPECS',
        'GIT_GLOB_PATHSPECS',
        'GIT_NOGLOB_PATHSPECS',
        'GIT_ICASE_PATHSPECS',
    ];

    public function __construct(
        private NotesDirVO $notesDir,
    ) {
    }

    /**
     * @param string $relativePath File path relative to the notes root.
     */
    public function commitFile(string $relativePath, string $message): void
    {
        $path = $this->checkNoteScope($relativePath);
        $this->commitChanges([$path], $message, directory: false, destination: $path);
    }

    /**
     * @param string[] $arguments
     * @param array<string, false>|null $env
     */
    private function run(array $arguments, ?array $env, ?string $input = null): string
    {
        $process = $this->requireGitProcess($arguments, $env);
        $process->setTimeout(30);
        $process->setInput($input);
        $process->mustRun();

        return $process->getOutput();
    }

    /**
     * @param string[] $arguments
     * @param array<string, false>|null $env
     */
    private function requireGitProcess(array $arguments, ?array $env): Process
    {
        return $this->createGitProcess($arguments, $env)
            ?? throw new \RuntimeException('Could not verify the Git work tree root for the notes directory.');
    }

    /**
     * @param string[] $arguments
     * @param array<string, false>|null $env
     */
    private function createGitProcess(array $arguments, ?array $env): ?Process
    {
        if ($env === null) {
            return null;
        }

        $root = $this->notesDir->value();
        $gitDir = $root . '/.git';
        // Pin the validated Git directory and work tree to prevent discovery in parent directories.
        return new Process(
            ['git', '--literal-pathspecs', '--git-dir=' . $gitDir, '--work-tree=' . $root, ...$arguments],
            $root,
            $env,
        );
    }

    /**
     * Validate once and reuse the resulting environment for all commands in the operation.
     *
     * @return array<string, false>|null
     */
    private function validatedGitEnvironment(bool $reportProbeError = false): ?array
    {
        $root = $this->notesDir->value();
        if (!$this->hasLocalMetadata($root . '/.git')) {
            return null;
        }

        // Symfony Process removes inherited variables set to false.
        // Without GIT_CONFIG_COUNT, Git ignores GIT_CONFIG_KEY_* and GIT_CONFIG_VALUE_*.
        $env = array_fill_keys(self::GIT_ENV_TO_UNSET, false);
        $probe = new Process(['git', 'rev-parse', '--show-toplevel'], $root, $env);
        $probe->setTimeout(30);
        try {
            $probe->run();
        } catch (ProcessRuntimeException $exception) {
            if ($reportProbeError) {
                throw $exception;
            }

            return null;
        }

        if (!$probe->isSuccessful()) {
            $error = trim($probe->getErrorOutput());
            if ($reportProbeError && $error !== '') {
                throw new \RuntimeException('Could not verify the Git work tree root for the notes directory. ' . $error);
            }

            return null;
        }

        $output = $probe->getOutput();
        // Remove only the newline Git appended, preserving whitespace in the actual path.
        $topLevel = str_ends_with($output, "\n") ? substr($output, 0, -1) : $output;
        if (!str_starts_with($topLevel, '/') || realpath($topLevel) !== $root) {
            return null;
        }

        return $env;
    }

    private function hasLocalMetadata(string $gitDir): bool
    {
        if (is_link($gitDir) || !is_dir($gitDir)) {
            return false;
        }

        try {
            $entries = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($gitDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST,
            );
            // Without FOLLOW_SYMLINKS, the iterator can reject symlinks without traversing them.
            foreach ($entries as $entry) {
                if ($entry->isLink()) {
                    return false;
                }
            }
        } catch (\UnexpectedValueException) {
            return false;
        }

        return !file_exists($gitDir . '/commondir')
            && !file_exists($gitDir . '/objects/info/alternates');
    }

    /**
     * Call after renaming the file on disk. Git can infer a rename from content similarity without git mv.
     */
    public function commitRename(string $oldRelativePath, string $newRelativePath, string $message): void
    {
        $oldPath = $this->checkNoteScope($oldRelativePath);
        $newPath = $this->checkNoteScope($newRelativePath);
        if ($oldPath === $newPath) {
            return;
        }

        $this->commitChanges([$oldPath, $newPath], $message, directory: false, destination: $newPath);
    }

    public function commitNewFile(string $relativePath, string $message): void
    {
        $this->commitFile($relativePath, $message);
    }

    public function commitDirectoryRename(string $oldRelativePath, string $newRelativePath, string $message): void
    {
        $this->commitDirectoryChanges($oldRelativePath, $newRelativePath, $message);
    }

    /**
     * Call after removing the file from disk.
     */
    public function commitDelete(string $relativePath, string $message): void
    {
        $this->commitChanges([$this->checkNoteScope($relativePath)], $message, directory: false);
    }

    public function commitDirectoryDelete(string $relativePath, string $message): void
    {
        $this->commitDirectoryChanges($relativePath, null, $message);
    }

    private function commitDirectoryChanges(string $oldPath, ?string $newPath, string $message): void
    {
        $oldPath = $this->checkDirectoryScope($oldPath);
        $newPath = $newPath === null ? null : $this->checkDirectoryScope($newPath);
        if ($oldPath === $newPath) {
            return;
        }

        $scopes = $newPath === null ? [$oldPath] : [$oldPath, $newPath];
        $this->commitChanges($scopes, $message, directory: true, destination: $newPath);
    }

    /**
     * @param non-empty-list<string> $scopes
     */
    private function commitChanges(array $scopes, string $message, bool $directory, ?string $destination = null): void
    {
        $root = $this->notesDir->value();
        if (!$directory && $destination !== null && !is_file($root . '/' . $destination)) {
            throw new \RuntimeException(sprintf('Note file is missing: %s', $destination));
        }

        $env = $this->validatedGitEnvironment(reportProbeError: true);
        $this->checkGitBooleanDisabled('core.ignorecase', $env);
        $this->checkGitBooleanDisabled('core.ignorestat', $env);
        $indexPaths = $this->readIndexPaths($scopes, $directory, $env);
        $trackedPaths = $this->addHeadPaths($indexPaths, $scopes, $directory, $env);

        $stagePaths = $indexPaths;
        foreach ($this->nulFields($this->run([
            'ls-files', '--others', '--exclude-standard', '-z', '--', ...$scopes,
        ], $env)) as $path) {
            $this->checkExactNotePath($path, $scopes, $directory);
            $stagePaths[$path] = true;
        }

        $this->checkIgnoredPaths($scopes[0], $destination, $directory, $trackedPaths, $stagePaths);

        if ($stagePaths !== []) {
            $pathsToStage = array_keys($stagePaths);
            $this->checkParentConflicts($scopes, $pathsToStage, $directory, $env);
            $this->run(
                ['add', '-A', '--pathspec-from-file=-', '--pathspec-file-nul', '--'],
                $env,
                implode("\0", $pathsToStage) . "\0",
            );
        }

        $pathsToCommit = $this->readIndexDiff(['--name-only'], $scopes, $env);
        if ($pathsToCommit === '') {
            return;
        }

        $this->run([
            '-c',
            'user.name=' . self::GIT_USER_NAME,
            '-c',
            'user.email=' . self::GIT_USER_EMAIL,
            'commit',
            '--only',
            '-m',
            $message,
            '--pathspec-from-file=-',
            '--pathspec-file-nul',
            '--',
        ], $env, $pathsToCommit);
    }

    /** @param array<string, false>|null $env */
    private function checkGitBooleanDisabled(string $key, ?array $env): void
    {
        $process = $this->requireGitProcess(['config', '--type=bool', '--get', $key], $env);
        $process->setTimeout(30);
        $process->run();
        // For git config --get, exit status 1 without stderr means the key is unset.
        if ($process->getExitCode() === 1 && $process->getErrorOutput() === '') {
            return;
        }
        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
        if ($process->getOutput() !== "false\n") {
            throw new \RuntimeException(sprintf('%s must be disabled to commit notes or directories.', $key));
        }
    }

    /**
     * @param list<string> $scopes
     * @param array<string, false>|null $env
     * @return array<int|string, true>
     */
    private function readIndexPaths(array $scopes, bool $directory, ?array $env): array
    {
        $paths = [];
        foreach ($this->nulFields($this->run(['ls-files', '-v', '--stage', '-z', '--', ...$scopes], $env)) as $entry) {
            [$metadata, $path] = explode("\t", $entry, 2);
            $this->checkExactNotePath($path, $scopes, $directory);
            if (!str_ends_with($metadata, ' 0')) {
                throw new \RuntimeException(sprintf('Unresolved Git index conflict: %s', $path));
            }
            $this->checkGitFileMode(substr($metadata, 2, 6), $path);

            // With ls-files -v, lowercase tags indicate assume-unchanged and S marks skip-worktree.
            $flags = match ($metadata[0]) {
                'h' => 'assume-unchanged',
                'S' => 'skip-worktree',
                's' => 'assume-unchanged, skip-worktree',
                default => null,
            };
            if ($flags !== null) {
                throw new \RuntimeException(sprintf('Unsupported Git index flags (%s): %s', $flags, $path));
            }

            $paths[$path] = true;
        }

        return $paths;
    }

    /**
     * @param array<int|string, true> $paths
     * @param list<string> $scopes
     * @param array<string, false>|null $env
     * @return array<int|string, true>
     */
    private function addHeadPaths(array $paths, array $scopes, bool $directory, ?array $env): array
    {
        // The index already covers unchanged HEAD entries. The old mode in diff --cached
        // covers the rest, including staged deletions.
        $changes = $this->nulFields($this->readIndexDiff(['--raw'], $scopes, $env));
        for ($i = 0; $i < count($changes); $i += 2) {
            $path = $changes[$i + 1];
            $this->checkExactNotePath($path, $scopes, $directory);
            $mode = substr($changes[$i], 1, 6);
            if ($mode !== '000000') {
                $this->checkGitFileMode($mode, $path);
                $paths[$path] = true;
            }
        }

        return $paths;
    }

    /**
     * @param list<string> $options
     * @param list<string> $scopes
     * @param array<string, false>|null $env
     */
    private function readIndexDiff(array $options, array $scopes, ?array $env): string
    {
        return $this->run([
            'diff', '--cached', '--no-renames', '--no-ext-diff', '--ignore-submodules=none',
            ...$options, '-z', '--', ...$scopes,
        ], $env);
    }

    /** @param list<string> $scopes */
    private function checkExactNotePath(string $path, array $scopes, bool $directory): void
    {
        // A literal pathspec can still match entries beneath a file path.
        if (!$directory && !in_array($path, $scopes, true)) {
            throw new \RuntimeException(sprintf('Subtree conflict outside the scope of the Git note operation: %s', $path));
        }
    }

    /**
     * @param array<int|string, true> $trackedPaths
     * @param array<int|string, true> $stagePaths
     */
    private function checkIgnoredPaths(
        string $oldPath,
        ?string $destination,
        bool $directory,
        array $trackedPaths,
        array $stagePaths,
    ): void {
        if (!$directory && $destination !== null && !isset($stagePaths[$destination])) {
            throw new \RuntimeException(sprintf('Git ignores the note file: %s', $destination));
        }

        $root = $this->notesDir->value();
        $oldPrefix = $oldPath . '/';
        foreach (array_keys($trackedPaths) as $knownPath) {
            $path = (string)$knownPath;
            $candidate = $directory && $destination !== null && str_starts_with($path, $oldPrefix)
                ? $destination . '/' . substr($path, strlen($oldPrefix))
                : $path;
            if (!isset($stagePaths[$candidate]) && is_file($root . '/' . $candidate)) {
                throw new \RuntimeException(sprintf('Git ignores a path for a tracked file: %s', $candidate));
            }
        }
    }

    /**
     * @param list<string> $scopes
     * @param list<int|string> $pathsToStage
     * @param array<string, false>|null $env
     */
    private function checkParentConflicts(array $scopes, array $pathsToStage, bool $directory, ?array $env): void
    {
        $parents = [];
        foreach ($scopes as $scope) {
            for ($parent = dirname($scope); $parent !== '.'; $parent = dirname($parent)) {
                $parents[$parent] = true;
            }
        }
        if ($parents === []) {
            return;
        }

        $parentPathspecs = array_map('strval', array_keys($parents));
        $entries = $this->run(['ls-files', '--cached', '-z', '--', ...$parentPathspecs], $env);
        // Include staged deletions because they still exist in HEAD.
        $entries .= $this->readIndexDiff(['--diff-filter=D', '--name-only'], $parentPathspecs, $env);

        $conflicts = [];
        foreach ($this->nulFields($entries) as $path) {
            if (!isset($parents[$path])) {
                continue;
            }
            foreach ($scopes as $scope) {
                if ($path === $scope || ($directory && str_starts_with($path, $scope . '/'))) {
                    continue 2;
                }
            }
            $conflicts[$path] = true;
        }
        if ($conflicts === []) {
            return;
        }

        $root = $this->notesDir->value();
        foreach ($pathsToStage as $path) {
            for ($parent = dirname((string)$path); $parent !== '.'; $parent = dirname($parent)) {
                // Staging the deletion of a missing child does not displace the parent entry.
                if (isset($conflicts[$parent]) && is_file($root . '/' . $path)) {
                    throw new \RuntimeException(sprintf('Parent path conflict outside the scope of the Git operation: %s', $parent));
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function nulFields(string $output): array
    {
        return $output === '' ? [] : explode("\0", substr($output, 0, -1));
    }

    private function checkGitFileMode(string $mode, string $path): void
    {
        if ($mode !== '100644' && $mode !== '100755') {
            throw new \RuntimeException(sprintf('Unsupported Git entry: %s', $path));
        }
    }

    private function checkScopePath(string $relativePath): string
    {
        if (str_starts_with($relativePath, '/') || str_contains($relativePath, "\0")) {
            throw new \RuntimeException(sprintf('Invalid path for the Git operation: %s', $relativePath));
        }

        $root = $this->notesDir->value();
        $components = [];
        foreach (explode('/', $relativePath) as $component) {
            if ($component === '' || $component === '.') {
                continue;
            }
            if ($component === '..' && $components !== []) {
                array_pop($components);
                continue;
            }
            if ($component === '..' || $component === '.git') {
                throw new \RuntimeException(sprintf('Invalid path for the Git operation: %s', $relativePath));
            }

            $components[] = $component;
            $candidate = $root . '/' . implode('/', $components);
            if (is_link($candidate)) {
                throw new \RuntimeException(sprintf('Symlink in the Git operation path: %s', $relativePath));
            }
            if (is_link($candidate . '/.git') || file_exists($candidate . '/.git')) {
                throw new \RuntimeException(sprintf('Nested Git repository: %s', $candidate));
            }
        }
        if ($components === []) {
            throw new \RuntimeException(sprintf('Invalid path for the Git operation: %s', $relativePath));
        }

        return implode('/', $components);
    }

    private function checkNoteScope(string $relativePath): string
    {
        $scope = $this->checkScopePath($relativePath);
        $file = $this->notesDir->value() . '/' . $scope;
        if (file_exists($file) && !is_file($file)) {
            throw new \RuntimeException(sprintf('Expected a regular note file: %s', $relativePath));
        }

        return $scope;
    }

    private function checkDirectoryScope(string $relativePath): string
    {
        $scope = $this->checkScopePath($relativePath);
        $directory = $this->notesDir->value() . '/' . $scope;
        if (is_dir($directory)) {
            $entries = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST,
            );
            foreach ($entries as $entry) {
                if ($entry->isLink() || $entry->getFilename() === '.git' || (!$entry->isDir() && !$entry->isFile())) {
                    throw new \RuntimeException(sprintf('Unsupported entry in the Git operation directory: %s', $entry));
                }
            }
        } elseif (file_exists($directory)) {
            throw new \RuntimeException(sprintf('Expected a directory: %s', $relativePath));
        }

        return $scope;
    }

    /**
     * Count commits ahead of the locally recorded upstream without contacting the remote.
     *
     * @return int|null Null if the repository or upstream count is unavailable.
     */
    public function unpushedCount(): ?int
    {
        $env = $this->validatedGitEnvironment();

        $upstreamProcess = $this->createGitProcess(['rev-parse', '--abbrev-ref', '@{upstream}'], $env);
        if ($upstreamProcess === null) {
            return null;
        }
        $upstreamProcess->run();

        if (!$upstreamProcess->isSuccessful()) {
            return null;
        }

        $countProcess = $this->createGitProcess(['rev-list', '--count', '@{upstream}..HEAD'], $env);
        if ($countProcess === null) {
            return null;
        }
        $countProcess->run();

        if (!$countProcess->isSuccessful()) {
            return null;
        }

        return (int)trim($countProcess->getOutput());
    }

    /**
     * @return array<int, array{hash: string, date: string, subject: string}>
     */
    public function getLog(int $limit = 50): array
    {
        $process = $this->createGitProcess(
            ['log', '--pretty=format:%h%x1f%cI%x1f%s', '-n', (string)$limit],
            $this->validatedGitEnvironment(),
        );
        if ($process === null) {
            return [];
        }
        $process->run();

        if (!$process->isSuccessful()) {
            return [];
        }

        $output = trim($process->getOutput());
        if ($output === '') {
            return [];
        }

        $entries = [];
        foreach (explode("\n", $output) as $line) {
            $parts = explode("\x1f", $line);
            if (count($parts) !== 3) {
                continue;
            }
            $entries[] = [
                'hash' => $parts[0],
                'date' => $parts[1],
                'subject' => $parts[2],
            ];
        }

        return $entries;
    }

    /**
     * @throws \RuntimeException If the repository is unavailable, no remote is configured, or the push fails.
     */
    public function push(): void
    {
        $env = $this->validatedGitEnvironment();
        $process = $this->requireGitProcess(['push'], $env);
        if (!$this->hasConfiguredRemote($env)) {
            throw new \RuntimeException('No Git remote is configured for push.');
        }

        $process->setTimeout(60); // Allow more time for the network round trip.
        $process->run();

        if (!$process->isSuccessful()) {
            // Keep Git output in the exception for diagnostics. The HTTP layer displays
            // a generic localized push error.
            $error = trim($process->getErrorOutput()) ?: trim($process->getOutput());
            throw new \RuntimeException(sprintf('Git push failed: %s', $error));
        }
    }

    public function hasRemote(): bool
    {
        return $this->hasConfiguredRemote($this->validatedGitEnvironment());
    }

    /**
     * @param array<string, false>|null $env
     */
    private function hasConfiguredRemote(?array $env): bool
    {
        $process = $this->createGitProcess(['remote'], $env);
        if ($process === null) {
            return false;
        }
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }
}
