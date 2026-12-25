#!/usr/bin/env python3
"""Record the ESP32 sketch's little-endian PCM UDP stream as mono WAV."""
import argparse
import socket
import struct
import time
import wave

HEADER = struct.Struct('<HHI')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--seconds', type=float, default=30)
    parser.add_argument('--out', default='capture.wav')
    parser.add_argument('--port', type=int, default=5005)
    parser.add_argument('--wait', type=float, default=30,
                        help='Seconds to wait for the first packet or a stalled stream')
    args = parser.parse_args()
    if args.seconds <= 0 or args.wait <= 0:
        parser.error('--seconds and --wait must be positive')
    wav = None
    rate = frames = packets = lost = 0
    expected = None
    last = time.monotonic()
    with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
        sock.bind(('0.0.0.0', args.port))
        sock.settimeout(0.5)
        print(f'Listening on UDP {args.port}; waiting up to {args.wait:g}s...', flush=True)
        try:
            while time.monotonic() - last < args.wait:
                try:
                    data, addr = sock.recvfrom(65535)
                except socket.timeout:
                    continue
                if len(data) != HEADER.size + 640:
                    continue
                magic, incoming_rate, seq = HEADER.unpack_from(data)
                if magic != 0xA51E or incoming_rate != 16000:
                    continue
                if wav is None:
                    rate = incoming_rate
                    wav = wave.open(args.out, 'wb')
                    wav.setparams((1, 2, rate, 0, 'NONE', 'not compressed'))
                    print(f'Receiving from {addr[0]} at {rate} Hz -> {args.out}', flush=True)
                target = int(args.seconds * rate)
                gap = 0 if expected is None else ((seq - expected + 2**31) % 2**32) - 2**31
                if gap < 0:
                    if seq != 0:
                        continue
                    gap = 0
                if gap > 0:
                    lost += gap
                    silence = min(gap * 320, rate * 2, target - frames)
                    wav.writeframesraw(b'\0\0' * silence)
                    frames += silence
                expected = (seq + 1) & 0xffffffff
                count = min(320, target - frames)
                wav.writeframesraw(data[HEADER.size:HEADER.size + count * 2])
                frames += count
                packets += 1
                last = time.monotonic()
                if frames >= target:
                    break
        except KeyboardInterrupt:
            print('\nStopped.')
        finally:
            if wav is not None:
                wav.close()
                print(f'Saved {args.out}: {frames / rate:.2f}s, {packets} packets, {lost} missing.')
            else:
                print('No audio received. Check board power, Wi-Fi and PC_IP in the sketch.')
    return 0 if packets else 1


if __name__ == '__main__':
    raise SystemExit(main())
