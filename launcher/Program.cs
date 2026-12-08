using System.Diagnostics;
using System.IO.Compression;
using System.Security.Cryptography;
using System.Text.Json;

internal static class Program
{
    private const string ManifestUrl =
        "https://raw.githubusercontent.com/huywashere/nro-web/main/updates.json";
    private const string GameExeRelativePath = "Ngọc Rồng 2/Nro2.online.exe";

    private static async Task<int> Main(string[] args)
    {
        Console.OutputEncoding = System.Text.Encoding.UTF8;
        string root = Path.Combine(
            Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
            "Nro2Online");
        string pointer = Path.Combine(root, "current.txt");
        string? currentGame = ReadInstalledGame(root, pointer);

        try
        {
            using var client = new HttpClient { Timeout = TimeSpan.FromMinutes(10) };
            using var response = await client.GetAsync(ManifestUrl);
            response.EnsureSuccessStatusCode();
            await using Stream manifestStream = await response.Content.ReadAsStreamAsync();
            using JsonDocument manifest = await JsonDocument.ParseAsync(manifestStream);
            JsonElement windows = manifest.RootElement.GetProperty("windows");
            string version = windows.GetProperty("version").GetString()
                ?? throw new InvalidDataException("Thiếu phiên bản Windows.");
            string packageUrl = windows.GetProperty("url").GetString()
                ?? throw new InvalidDataException("Thiếu địa chỉ tải Windows.");
            string expectedHash = windows.GetProperty("sha256").GetString()
                ?? throw new InvalidDataException("Thiếu mã kiểm tra Windows.");
            if (expectedHash.Length != 64 || !expectedHash.All(Uri.IsHexDigit))
                throw new InvalidDataException("Mã kiểm tra SHA-256 không hợp lệ.");
            if (!Uri.TryCreate(packageUrl, UriKind.Absolute, out Uri? uri)
                || (uri.Scheme != Uri.UriSchemeHttps && uri.Scheme != Uri.UriSchemeHttp))
                throw new InvalidDataException("Địa chỉ tải không hợp lệ.");

            string installDir = Path.Combine(root, expectedHash.ToLowerInvariant());
            string gameExe = Path.Combine(installDir,
                GameExeRelativePath.Replace('/', Path.DirectorySeparatorChar));
            if (!File.Exists(gameExe))
            {
                Console.WriteLine("Đang cập nhật Ngọc Rồng 2 lên bản " + version + "...");
                await InstallAsync(client, uri, expectedHash, root, installDir, gameExe);
            }

            Directory.CreateDirectory(root);
            File.WriteAllText(pointer, expectedHash.ToLowerInvariant());
            currentGame = gameExe;
            if (args.Contains("--verify-only", StringComparer.Ordinal))
            {
                Console.WriteLine("Đã chuẩn bị bản " + version + ": " + gameExe);
                return 0;
            }
        }
        catch (Exception error) when (currentGame is not null
            && !args.Contains("--verify-only", StringComparer.Ordinal))
        {
            Console.Error.WriteLine("Không kiểm tra được bản mới: " + error.Message);
            Console.Error.WriteLine("Đang mở bản đã cài.");
        }
        catch (Exception error)
        {
            Console.Error.WriteLine("Không thể chuẩn bị game: " + error.Message);
            Console.Error.WriteLine("Nhấn Enter để đóng cửa sổ.");
            if (!Console.IsInputRedirected) Console.ReadLine();
            return 1;
        }

        if (currentGame is null) return 1;
        Console.WriteLine("Đang mở game...");
        Process.Start(new ProcessStartInfo(currentGame)
        {
            WorkingDirectory = Path.GetDirectoryName(currentGame)!,
            UseShellExecute = true
        });
        return 0;
    }

    private static string? ReadInstalledGame(string root, string pointer)
    {
        if (!File.Exists(pointer)) return null;
        string hash = File.ReadAllText(pointer).Trim();
        if (hash.Length != 64 || !hash.All(Uri.IsHexDigit)) return null;
        string gameExe = Path.Combine(root, hash,
            GameExeRelativePath.Replace('/', Path.DirectorySeparatorChar));
        return File.Exists(gameExe) ? gameExe : null;
    }

    private static async Task InstallAsync(
        HttpClient client, Uri packageUrl, string expectedHash,
        string root, string installDir, string gameExe)
    {
        Directory.CreateDirectory(root);
        string staging = Path.Combine(root, ".install-" + Guid.NewGuid().ToString("N"));
        Directory.CreateDirectory(staging);
        try
        {
            string archive = Path.Combine(staging, "game.zip");
            using var response = await client.GetAsync(
                packageUrl, HttpCompletionOption.ResponseHeadersRead);
            response.EnsureSuccessStatusCode();
            await using (Stream input = await response.Content.ReadAsStreamAsync())
            await using (FileStream output = File.Create(archive))
                await input.CopyToAsync(output);

            await using FileStream verifyStream = File.OpenRead(archive);
            string actualHash = Convert.ToHexString(
                await SHA256.HashDataAsync(verifyStream));
            if (!actualHash.Equals(expectedHash, StringComparison.OrdinalIgnoreCase))
                throw new InvalidDataException("Gói game không khớp mã SHA-256.");

            Console.WriteLine("Đang giải nén game...");
            string extracted = Path.Combine(staging, "content");
            ZipFile.ExtractToDirectory(archive, extracted);
            string extractedExe = Path.Combine(extracted,
                GameExeRelativePath.Replace('/', Path.DirectorySeparatorChar));
            if (!File.Exists(extractedExe))
                throw new InvalidDataException("Gói game thiếu Nro2.online.exe.");

            if (!Directory.Exists(installDir))
                Directory.Move(extracted, installDir);
            else if (!File.Exists(gameExe))
                throw new IOException("Thư mục game đã tồn tại nhưng chưa hoàn chỉnh.");
        }
        finally
        {
            if (Directory.Exists(staging))
                Directory.Delete(staging, recursive: true);
        }
    }
}
