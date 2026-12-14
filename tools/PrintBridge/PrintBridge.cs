// PrintBridge.exe - local raw ESC/POS print bridge for Laboratory POS.
//
// The Laravel application POSTs raw ESC/POS bytes to /print with connection
// details in HTTP headers. The bridge writes those bytes straight to a Windows
// spooler printer, a network socket or a serial port. It intentionally uses a
// tiny TcpListener based HTTP server instead of HttpListener so that it can run
// from a normal user account without a URL ACL reservation.
//
// Build (see tools/build-tools.ps1):
//   csc.exe /target:exe /out:PrintBridge.exe PrintBridge.cs

using System;
using System.Collections.Generic;
using System.Drawing.Printing;
using System.Globalization;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Runtime.InteropServices;
using System.Text;
using System.Threading;

namespace LaboratoryPos
{
    internal static class Program
    {
        private const string ServiceName = "PrintBridge";
        private const string Version = "1.0.0";

        private static int _port = 9101;
        private static string _bind = "127.0.0.1";
        private static string _logPath;

        private static int Main(string[] args)
        {
            _logPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "printbridge.log");

            for (int i = 0; i < args.Length; i++)
            {
                string arg = args[i];
                if ((arg == "--port" || arg == "-p") && i + 1 < args.Length)
                {
                    int parsed;
                    if (int.TryParse(args[++i], out parsed) && parsed > 0 && parsed < 65536)
                    {
                        _port = parsed;
                    }
                }
                else if ((arg == "--bind" || arg == "-b") && i + 1 < args.Length)
                {
                    _bind = args[++i];
                }
                else if (arg == "--version")
                {
                    Console.WriteLine(ServiceName + " " + Version);
                    return 0;
                }
                else if (arg == "--help" || arg == "-h" || arg == "/?")
                {
                    Console.WriteLine("Usage: PrintBridge.exe [--port 9101] [--bind 127.0.0.1]");
                    return 0;
                }
            }

            TcpListener listener;
            try
            {
                IPAddress address = _bind == "*" || _bind == "0.0.0.0"
                    ? IPAddress.Any
                    : IPAddress.Parse(_bind);

                listener = new TcpListener(address, _port);
                listener.Start(50);
            }
            catch (Exception ex)
            {
                Log("ERROR cannot listen on " + _bind + ":" + _port + " - " + ex.Message);
                Console.Error.WriteLine("PrintBridge could not start: " + ex.Message);
                return 2;
            }

            Log("INFO " + ServiceName + " " + Version + " listening on http://" + _bind + ":" + _port + "/");

            while (true)
            {
                try
                {
                    TcpClient client = listener.AcceptTcpClient();
                    ThreadPool.QueueUserWorkItem(HandleClient, client);
                }
                catch (Exception ex)
                {
                    Log("ERROR accept failed - " + ex.Message);
                }
            }
        }

        private static void HandleClient(object state)
        {
            TcpClient client = (TcpClient)state;
            NetworkStream stream = null;

            try
            {
                client.ReceiveTimeout = 15000;
                client.SendTimeout = 15000;
                stream = client.GetStream();

                string requestLine;
                Dictionary<string, string> headers;
                byte[] body = ReadRequest(stream, out requestLine, out headers);

                if (requestLine == null)
                {
                    return;
                }

                string[] parts = requestLine.Split(' ');
                if (parts.Length < 2)
                {
                    WriteJson(stream, 400, "{\"ok\":false,\"error\":\"Malformed request line.\"}");
                    return;
                }

                string method = parts[0].ToUpperInvariant();
                string path = parts[1];
                int query = path.IndexOf('?');
                if (query >= 0)
                {
                    path = path.Substring(0, query);
                }

                if (!path.StartsWith("/"))
                {
                    path = "/" + path;
                }

                if (method == "OPTIONS")
                {
                    WriteEmpty(stream, 204);
                    return;
                }

                if (method == "GET" && path == "/health")
                {
                    WriteJson(stream, 200, HealthJson());
                    return;
                }

                if (method == "GET" && path == "/printers")
                {
                    WriteJson(stream, 200, PrintersJson());
                    return;
                }

                if (method == "POST" && path == "/print")
                {
                    HandlePrint(stream, headers, body);
                    return;
                }

                WriteJson(stream, 404, "{\"ok\":false,\"error\":\"Unknown endpoint " + JsonEscape(path) + ".\"}");
            }
            catch (Exception ex)
            {
                Log("ERROR request failed - " + ex.Message);
                try
                {
                    if (stream != null)
                    {
                        WriteJson(stream, 500, "{\"ok\":false,\"error\":\"" + JsonEscape(ex.Message) + "\"}");
                    }
                }
                catch
                {
                    // client already gone
                }
            }
            finally
            {
                try
                {
                    if (stream != null)
                    {
                        stream.Close();
                    }
                    client.Close();
                }
                catch
                {
                    // ignore
                }
            }
        }

        private static void HandlePrint(NetworkStream stream, Dictionary<string, string> headers, byte[] body)
        {
            if (body == null || body.Length == 0)
            {
                WriteJson(stream, 400, "{\"ok\":false,\"error\":\"Empty print job.\"}");
                return;
            }

            string connection = Header(headers, "X-Connection").ToLowerInvariant();
            string printerName = Header(headers, "X-Printer");
            string ip = Header(headers, "X-Ip");
            string serial = Header(headers, "X-Serial");
            string jobName = Header(headers, "X-Job");
            int port = IntHeader(headers, "X-Port", 9100);
            int baud = IntHeader(headers, "X-Baud", 9600);

            if (jobName.Length == 0)
            {
                jobName = "Laboratory POS";
            }

            if (connection.Length == 0)
            {
                connection = ip.Length > 0 ? "network" : "windows";
            }

            try
            {
                switch (connection)
                {
                    case "windows":
                    case "usb":
                    case "shared":
                        if (printerName.Length == 0)
                        {
                            WriteJson(stream, 400, "{\"ok\":false,\"error\":\"No Windows printer name configured.\"}");
                            return;
                        }
                        RawPrinter.Send(printerName, jobName, body);
                        Log("INFO printed " + body.Length + " bytes to Windows printer '" + printerName + "'");
                        WriteJson(stream, 200, "{\"ok\":true,\"message\":\"" + JsonEscape("Sent to " + printerName + ".") + "\"}");
                        return;

                    case "network":
                    case "tcp":
                    case "ethernet":
                        if (ip.Length == 0)
                        {
                            WriteJson(stream, 400, "{\"ok\":false,\"error\":\"No network printer IP configured.\"}");
                            return;
                        }
                        RawPrinter.SendTcp(ip, port, body);
                        Log("INFO printed " + body.Length + " bytes to " + ip + ":" + port);
                        WriteJson(stream, 200, "{\"ok\":true,\"message\":\"" + JsonEscape("Sent to " + ip + ":" + port + ".") + "\"}");
                        return;

                    case "serial":
                    case "com":
                        if (serial.Length == 0)
                        {
                            WriteJson(stream, 400, "{\"ok\":false,\"error\":\"No serial port configured.\"}");
                            return;
                        }
                        RawPrinter.SendSerial(serial, baud, body);
                        Log("INFO printed " + body.Length + " bytes to serial " + serial + " @" + baud);
                        WriteJson(stream, 200, "{\"ok\":true,\"message\":\"" + JsonEscape("Sent to " + serial + ".") + "\"}");
                        return;

                    default:
                        WriteJson(stream, 400, "{\"ok\":false,\"error\":\"" + JsonEscape("Unsupported connection type '" + connection + "'.") + "\"}");
                        return;
                }
            }
            catch (Exception ex)
            {
                Log("ERROR print failed (" + connection + ") - " + ex.Message);
                WriteJson(stream, 502, "{\"ok\":false,\"error\":\"" + JsonEscape(ex.Message) + "\"}");
            }
        }

        private static string HealthJson()
        {
            return "{\"ok\":true,\"service\":\"" + ServiceName + "\",\"version\":\"" + Version + "\",\"printers\":" + PrinterArray() + "}";
        }

        private static string PrintersJson()
        {
            return "{\"ok\":true,\"printers\":" + PrinterArray() + "}";
        }

        private static string PrinterArray()
        {
            StringBuilder sb = new StringBuilder("[");
            bool first = true;

            try
            {
                foreach (string name in PrinterSettings.InstalledPrinters)
                {
                    if (!first)
                    {
                        sb.Append(',');
                    }
                    sb.Append('"').Append(JsonEscape(name)).Append('"');
                    first = false;
                }
            }
            catch (Exception ex)
            {
                Log("WARN could not enumerate printers - " + ex.Message);
            }

            sb.Append(']');
            return sb.ToString();
        }

        private static byte[] ReadRequest(NetworkStream stream, out string requestLine, out Dictionary<string, string> headers)
        {
            requestLine = null;
            headers = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);

            MemoryStream buffer = new MemoryStream();
            byte[] chunk = new byte[4096];
            int headerEnd = -1;

            while (headerEnd < 0)
            {
                int read = stream.Read(chunk, 0, chunk.Length);
                if (read <= 0)
                {
                    return null;
                }
                buffer.Write(chunk, 0, read);
                headerEnd = IndexOfDoubleCrlf(buffer.GetBuffer(), (int)buffer.Length);
            }

            byte[] all = buffer.GetBuffer();
            int headerLength = headerEnd + 4;
            string headerText = Encoding.ASCII.GetString(all, 0, headerEnd);
            string[] lines = headerText.Split(new string[] { "\r\n" }, StringSplitOptions.None);

            if (lines.Length == 0 || lines[0].Trim().Length == 0)
            {
                return null;
            }

            requestLine = lines[0].Trim();

            for (int i = 1; i < lines.Length; i++)
            {
                string line = lines[i];
                int colon = line.IndexOf(':');
                if (colon > 0)
                {
                    string key = line.Substring(0, colon).Trim();
                    string value = line.Substring(colon + 1).Trim();
                    headers[key] = value;
                }
            }

            int contentLength = 0;
            string lengthHeader;
            if (headers.TryGetValue("Content-Length", out lengthHeader))
            {
                int.TryParse(lengthHeader, NumberStyles.Integer, CultureInfo.InvariantCulture, out contentLength);
            }

            if (contentLength < 0)
            {
                contentLength = 0;
            }

            byte[] body = new byte[contentLength];
            int alreadyRead = (int)buffer.Length - headerLength;
            if (alreadyRead > 0)
            {
                Array.Copy(all, headerLength, body, 0, Math.Min(alreadyRead, contentLength));
            }

            int remaining = contentLength - Math.Min(alreadyRead, contentLength);
            int offset = Math.Min(alreadyRead, contentLength);

            while (remaining > 0)
            {
                int read = stream.Read(body, offset, remaining);
                if (read <= 0)
                {
                    break;
                }
                offset += read;
                remaining -= read;
            }

            return body;
        }

        private static int IndexOfDoubleCrlf(byte[] data, int length)
        {
            for (int i = 0; i + 3 < length; i++)
            {
                if (data[i] == 13 && data[i + 1] == 10 && data[i + 2] == 13 && data[i + 3] == 10)
                {
                    return i;
                }
            }
            return -1;
        }

        private static string Header(Dictionary<string, string> headers, string name)
        {
            string value;
            if (headers.TryGetValue(name, out value))
            {
                return (value ?? string.Empty).Trim();
            }
            return string.Empty;
        }

        private static int IntHeader(Dictionary<string, string> headers, string name, int fallback)
        {
            int parsed;
            string value = Header(headers, name);
            if (int.TryParse(value, NumberStyles.Integer, CultureInfo.InvariantCulture, out parsed) && parsed > 0)
            {
                return parsed;
            }
            return fallback;
        }

        private static void WriteJson(NetworkStream stream, int status, string json)
        {
            byte[] payload = Encoding.UTF8.GetBytes(json);
            WriteResponse(stream, status, "application/json; charset=utf-8", payload);
        }

        private static void WriteEmpty(NetworkStream stream, int status)
        {
            WriteResponse(stream, status, "text/plain", new byte[0]);
        }

        private static void WriteResponse(NetworkStream stream, int status, string contentType, byte[] payload)
        {
            string reason = status == 200 ? "OK"
                : status == 204 ? "No Content"
                : status == 400 ? "Bad Request"
                : status == 404 ? "Not Found"
                : status == 500 ? "Internal Server Error"
                : status == 502 ? "Bad Gateway"
                : "Error";

            StringBuilder head = new StringBuilder();
            head.Append("HTTP/1.1 ").Append(status).Append(' ').Append(reason).Append("\r\n");
            head.Append("Content-Type: ").Append(contentType).Append("\r\n");
            head.Append("Content-Length: ").Append(payload.Length).Append("\r\n");
            head.Append("Cache-Control: no-store\r\n");
            head.Append("Access-Control-Allow-Origin: *\r\n");
            head.Append("Access-Control-Allow-Headers: Content-Type, X-Connection, X-Printer, X-Ip, X-Port, X-Serial, X-Baud, X-Job\r\n");
            head.Append("Access-Control-Allow-Methods: GET, POST, OPTIONS\r\n");
            head.Append("Connection: close\r\n\r\n");

            byte[] headBytes = Encoding.ASCII.GetBytes(head.ToString());
            stream.Write(headBytes, 0, headBytes.Length);
            if (payload.Length > 0)
            {
                stream.Write(payload, 0, payload.Length);
            }
            stream.Flush();
        }

        private static string JsonEscape(string value)
        {
            if (value == null)
            {
                return string.Empty;
            }

            StringBuilder sb = new StringBuilder(value.Length + 8);
            foreach (char c in value)
            {
                switch (c)
                {
                    case '"': sb.Append("\\\""); break;
                    case '\\': sb.Append("\\\\"); break;
                    case '\r': sb.Append("\\r"); break;
                    case '\n': sb.Append("\\n"); break;
                    case '\t': sb.Append("\\t"); break;
                    default:
                        if (c < 32)
                        {
                            sb.Append("\\u").Append(((int)c).ToString("x4", CultureInfo.InvariantCulture));
                        }
                        else
                        {
                            sb.Append(c);
                        }
                        break;
                }
            }
            return sb.ToString();
        }

        internal static void Log(string message)
        {
            try
            {
                string line = DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture) + " " + message + Environment.NewLine;
                File.AppendAllText(_logPath, line, Encoding.UTF8);
            }
            catch
            {
                // logging must never break printing
            }
        }
    }

    internal static class RawPrinter
    {
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
        private class DOCINFOA
        {
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pDocName;
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pOutputFile;
            [MarshalAs(UnmanagedType.LPWStr)]
            public string pDataType;
        }

        [DllImport("winspool.drv", EntryPoint = "OpenPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
        private static extern bool OpenPrinter(string src, out IntPtr hPrinter, IntPtr pd);

        [DllImport("winspool.drv", EntryPoint = "ClosePrinter", SetLastError = true)]
        private static extern bool ClosePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", EntryPoint = "StartDocPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
        private static extern bool StartDocPrinter(IntPtr hPrinter, int level, [In, MarshalAs(UnmanagedType.LPStruct)] DOCINFOA di);

        [DllImport("winspool.drv", EntryPoint = "EndDocPrinter", SetLastError = true)]
        private static extern bool EndDocPrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", EntryPoint = "StartPagePrinter", SetLastError = true)]
        private static extern bool StartPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", EntryPoint = "EndPagePrinter", SetLastError = true)]
        private static extern bool EndPagePrinter(IntPtr hPrinter);

        [DllImport("winspool.drv", EntryPoint = "WritePrinter", SetLastError = true)]
        private static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

        public static void Send(string printerName, string jobName, byte[] bytes)
        {
            IntPtr printer = IntPtr.Zero;

            try
            {
                if (!OpenPrinter(printerName, out printer, IntPtr.Zero))
                {
                    throw new InvalidOperationException("Cannot open printer '" + printerName + "'. Check the printer name in settings.");
                }

                DOCINFOA doc = new DOCINFOA();
                doc.pDocName = jobName;
                doc.pDataType = "RAW";

                if (!StartDocPrinter(printer, 1, doc))
                {
                    throw new InvalidOperationException("Could not start a print job on '" + printerName + "'.");
                }

                try
                {
                    if (!StartPagePrinter(printer))
                    {
                        throw new InvalidOperationException("Could not start a print page on '" + printerName + "'.");
                    }

                    try
                    {
                        IntPtr unmanaged = Marshal.AllocCoTaskMem(bytes.Length);
                        try
                        {
                            Marshal.Copy(bytes, 0, unmanaged, bytes.Length);
                            int written;
                            if (!WritePrinter(printer, unmanaged, bytes.Length, out written))
                            {
                                throw new InvalidOperationException("The printer driver rejected the job for '" + printerName + "'.");
                            }
                            if (written != bytes.Length)
                            {
                                throw new InvalidOperationException("Only " + written + " of " + bytes.Length + " bytes reached '" + printerName + "'.");
                            }
                        }
                        finally
                        {
                            Marshal.FreeCoTaskMem(unmanaged);
                        }
                    }
                    finally
                    {
                        EndPagePrinter(printer);
                    }
                }
                finally
                {
                    EndDocPrinter(printer);
                }
            }
            finally
            {
                if (printer != IntPtr.Zero)
                {
                    ClosePrinter(printer);
                }
            }
        }

        public static void SendTcp(string host, int port, byte[] bytes)
        {
            using (TcpClient client = new TcpClient())
            {
                IAsyncResult result = client.BeginConnect(host, port, null, null);
                if (!result.AsyncWaitHandle.WaitOne(TimeSpan.FromSeconds(4)))
                {
                    throw new InvalidOperationException("Timed out connecting to " + host + ":" + port + ".");
                }
                client.EndConnect(result);

                using (NetworkStream stream = client.GetStream())
                {
                    stream.Write(bytes, 0, bytes.Length);
                    stream.Flush();
                }
            }
        }

        public static void SendSerial(string portName, int baud, byte[] bytes)
        {
            using (System.IO.Ports.SerialPort port = new System.IO.Ports.SerialPort(portName, baud, System.IO.Ports.Parity.None, 8, System.IO.Ports.StopBits.One))
            {
                port.WriteTimeout = 5000;
                port.Open();
                port.Write(bytes, 0, bytes.Length);
                port.BaseStream.Flush();
                Thread.Sleep(250);
            }
        }
    }
}
