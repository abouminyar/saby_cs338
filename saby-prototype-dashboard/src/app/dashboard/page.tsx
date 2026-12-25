"use client"

import { useEffect, useState } from "react"
import { Activity, CircleStop, Download, ExternalLink, Play, Save, Usb, Wifi } from "lucide-react"
import { QRCodeSVG } from "qrcode.react"

import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"

const API = "http://127.0.0.1:8080"

type DeviceStatus = {
  device_id: string | null
  online: boolean
  packets: number
  lost: number
  device_ip: string | null
  recording: boolean
  recording_started: number | null
  recording_progress: number
  last_recording: string | null
  last_analysis: AnalysisResult | null
}

type AnalysisResult = { label: string; score: number; threshold: number; abnormal: boolean }
type Recording = { name: string; url: string; size: number; created_at: number; kind: "test" | "event"; analysis?: AnalysisResult | null }
type DeviceProfile = { device_id: string; ap_name: string; ap_password: string; pairing_token: string; created_at: number }

const emptyStatus: DeviceStatus = {
  device_id: null,
  online: false,
  packets: 0,
  lost: 0,
  device_ip: null,
  recording: false,
  recording_started: null,
  recording_progress: 0,
  last_recording: null,
  last_analysis: null,
}

export default function Page() {
  const [name, setName] = useState("جهاز الطفل 01")
  const [savedName, setSavedName] = useState("جهاز الطفل 01")
  const [status, setStatus] = useState<DeviceStatus>(emptyStatus)
  const [recordings, setRecordings] = useState<Recording[]>([])
  const [message, setMessage] = useState("بانتظار اتصال الجهاز")
  const [backendReady, setBackendReady] = useState(false)
  const [usbConnected, setUsbConnected] = useState(false)
  const [profile, setProfile] = useState<DeviceProfile | null>(null)
  const [provisioning, setProvisioning] = useState(false)

  useEffect(() => {
    let active = true
    async function refresh() {
      try {
        const [statusResponse, eventsResponse, devicesResponse, detectResponse] = await Promise.all([
          fetch(`${API}/api/status`, { cache: "no-store" }),
          fetch(`${API}/api/events`, { cache: "no-store" }),
          fetch(`${API}/api/devices`, { cache: "no-store" }),
          fetch(`${API}/api/device/detect`, { cache: "no-store" }),
        ])
        if (!statusResponse.ok || !eventsResponse.ok || !devicesResponse.ok || !detectResponse.ok) throw new Error("backend")
        const nextStatus = (await statusResponse.json()) as DeviceStatus
        const nextEvents = (await eventsResponse.json()) as Recording[]
        const devices = (await devicesResponse.json()) as DeviceProfile[]
        const detection = (await detectResponse.json()) as { connected: boolean }
        if (active) {
          setStatus(nextStatus)
          setRecordings(nextEvents)
          setProfile(devices.at(-1) ?? null)
          setUsbConnected(detection.connected)
          setBackendReady(true)
        }
      } catch {
        if (active) setBackendReady(false)
      }
    }
    void refresh()
    const timer = window.setInterval(refresh, 1000)
    return () => {
      active = false
      window.clearInterval(timer)
    }
  }, [])

  function saveName() {
    const value = name.trim() || "جهاز بدون اسم"
    setName(value)
    setSavedName(value)
    localStorage.setItem("saby-device-name", value)
    setMessage("تم حفظ اسم الجهاز")
  }

  async function startRecording() {
    try {
      const response = await fetch(`${API}/api/test/start`, { method: "POST" })
      const result = await response.json()
      if (!response.ok) throw new Error(result.error || "تعذر بدء التسجيل")
      setMessage(result.completed ? `اكتمل تسجيل USB وحُفظ: ${result.name}` : result.waiting_for_device ? "تم طلب الاختبار؛ سيبدأ التسجيل فور وصول بيانات الجهاز" : "بدأ تسجيل الجهاز لمدة 5 ثوانٍ")
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "تعذر بدء التسجيل")
    }
  }

  async function stopRecording() {
    await fetch(`${API}/api/test/stop`, { method: "POST" })
    setMessage("تم إيقاف التسجيل")
  }

  async function provisionDevice() {
    setProvisioning(true)
    setMessage("جاري إنشاء الهوية وكتابتها داخل الجهاز…")
    try {
      const response = await fetch(`${API}/api/device/provision`, { method: "POST" })
      const result = await response.json()
      if (!response.ok) throw new Error(result.error || "تعذر تجهيز الجهاز")
      setProfile(result.device as DeviceProfile)
      setMessage(`تم تجهيز ${result.device.device_id}. يمكن فصله وتشغيله من الشاحن الآن.`)
    } catch (error) {
      setMessage(error instanceof Error ? error.message : "تعذر تجهيز الجهاز")
    } finally {
      setProvisioning(false)
    }
  }

  const qrValue = profile ? `WIFI:T:WPA;S:${profile.ap_name};P:${profile.ap_password};;` : ""

  return (
    <main dir="rtl" className="min-h-screen bg-background text-foreground">
      <header className="border-b">
        <div className="mx-auto flex h-16 max-w-6xl items-center px-4 lg:px-6">
          <div className="flex items-center gap-3">
            <span className="grid size-9 place-items-center rounded-full bg-primary font-semibold text-primary-foreground">M</span>
            <div><p className="font-semibold">SABY</p><p className="text-xs text-muted-foreground">إعداد واختبار الجهاز</p></div>
          </div>
          <Badge variant={status.online ? "default" : "outline"} className="mr-auto">
            {status.online ? "الجهاز متصل" : "الجهاز غير متصل"}
          </Badge>
        </div>
      </header>

      <div className="mx-auto max-w-6xl space-y-6 p-4 py-8 lg:p-6">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">إعداد واختبار {savedName}</h1>
          <p className="mt-1 text-muted-foreground">الربط والتسجيل ومشاهدة النتائج مباشرة في صفحة واحدة.</p>
        </div>

        <div className="grid gap-6 lg:grid-cols-2">
          <Card>
            <CardHeader><CardTitle>بيانات الجهاز</CardTitle><CardDescription>هوية ثابتة واسم قابل للتعديل.</CardDescription></CardHeader>
            <CardContent className="space-y-4">
              <div className="flex items-center justify-between rounded-lg border p-3 text-sm"><span className="flex items-center gap-2"><Usb className="size-4" />اتصال USB</span><Badge variant={usbConnected ? "default" : "outline"}>{usbConnected ? "متصل" : "غير متصل"}</Badge></div>
              <div className="space-y-2"><Label>Device ID</Label><Input value={profile?.device_id ?? "لم يتم إنشاء هوية بعد"} disabled className="font-mono" /></div>
              <div className="space-y-2"><Label htmlFor="device-name">اسم الجهاز</Label><Input id="device-name" value={name} onChange={(event) => setName(event.target.value)} /></div>
              <div className="flex flex-wrap gap-2"><Button disabled={!usbConnected || provisioning} onClick={provisionDevice}><Usb />{provisioning ? "جاري التجهيز…" : "إنشاء ID وكتابته للجهاز"}</Button><Button variant="outline" onClick={saveName}><Save />حفظ الاسم</Button></div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle>ربط Wi‑Fi</CardTitle><CardDescription>يتم إدخال شبكة المنزل داخل صفحة إعداد الجهاز الآمنة.</CardDescription></CardHeader>
            <CardContent className="space-y-4">
              <div className="rounded-lg border p-4 text-sm leading-7">
                <p><strong>1.</strong> امسح QR للاتصال بشبكة الجهاز.</p>
                <p><strong>2.</strong> افتح صفحة الإعداد وأدخل Wi‑Fi المنزل.</p>
                <p><strong>3.</strong> الجهاز يعيد التشغيل ويتصل بالسيرفر مباشرة.</p>
              </div>
              <Button disabled={!profile} variant="outline" onClick={() => window.open("http://192.168.4.1", "_blank")}><Wifi />فتح صفحة إعداد الجهاز<ExternalLink /></Button>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle>QR الخاص بالجهاز</CardTitle><CardDescription>يربط الهاتف بشبكة إعداد SABY لهذا الجهاز.</CardDescription></CardHeader>
            <CardContent>
              <div className="flex h-56 flex-col items-center justify-center gap-3 rounded-lg border border-dashed">
                {profile ? <><QRCodeSVG value={qrValue} size={150} bgColor="transparent" fgColor="currentColor" level="M" /><code className="text-xs">{profile.ap_name}</code></> : <><Usb className="size-12 text-muted-foreground" /><p className="text-sm text-muted-foreground">وصّل الجهاز واضغط إنشاء ID أولًا</p></>}
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader><CardTitle>اختبار التسجيل من الجهاز</CardTitle><CardDescription>يعمل مباشرة عبر USB، أو عبر Wi‑Fi بعد فصل الكابل. المصدر دائمًا ميكروفون INMP441.</CardDescription></CardHeader>
            <CardContent className="space-y-4">
              <div className="flex h-28 flex-col items-center justify-center gap-2 rounded-lg border border-dashed text-sm">
                {status.recording && !status.recording_started ? <><Activity className="animate-pulse" /><span>طلب الاختبار محفوظ — بانتظار ربط الجهاز بالـWi‑Fi</span></> : status.recording ? <><Activity className="animate-pulse" /><span>الجهاز يسجل ويرسل… {status.recording_progress}%</span></> : status.last_analysis ? <><Badge variant={status.last_analysis.abnormal ? "default" : "outline"}>{status.last_analysis.label}</Badge><span>درجة CNN: {(status.last_analysis.score * 100).toFixed(1)}%</span></> : status.online ? <span>جاهز · مصدر الصوت ESP32 عند {status.device_ip}</span> : usbConnected ? <span>جاهز للاختبار مباشرة عبر USB</span> : <span>شغّل الجهاز ثم اربطه بالـWi‑Fi عبر QR</span>}
              </div>
              <div className="flex gap-2">
                <Button disabled={status.recording} onClick={startRecording}><Play />اختبار الجهاز الآن — 5 ثوانٍ</Button>
                <Button variant="outline" disabled={!status.recording} onClick={stopRecording}><CircleStop />إيقاف</Button>
              </div>
              <p className="text-xs text-muted-foreground">الحزم المستلمة: {status.packets.toLocaleString("ar")} · المفقودة: {status.lost.toLocaleString("ar")}</p>
            </CardContent>
          </Card>
        </div>

        <Card>
          <CardHeader><CardTitle>التسجيلات</CardTitle><CardDescription>في وضع الاختبار يُحفظ كل تسجيل من الجهاز، طبيعيًا كان أو غير طبيعي، للاستماع والتأكد من جودة الصوت.</CardDescription></CardHeader>
          <CardContent>
            {recordings.length ? <div className="space-y-3">{recordings.map((recording) => <div key={recording.name} className="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-center"><div className="min-w-0 flex-1"><div className="flex flex-wrap items-center gap-2"><p className="truncate font-medium">{recording.name}</p><Badge variant="outline">{recording.kind === "test" ? "تسجيل اختبار" : "تسجيل حدث"}</Badge>{recording.analysis && <Badge variant={recording.analysis.abnormal ? "default" : "outline"}>{recording.analysis.label} · {(recording.analysis.score * 100).toFixed(1)}%</Badge>}</div><p className="text-xs text-muted-foreground">{new Date(recording.created_at * 1000).toLocaleString("ar-LY")}</p></div><audio controls src={recording.url} className="h-9 max-w-full" /><Button variant="outline" size="icon" asChild><a href={recording.url} download><Download /><span className="sr-only">تنزيل</span></a></Button></div>)}</div> : <div className="flex h-28 flex-col items-center justify-center gap-2 rounded-lg border border-dashed text-sm text-muted-foreground"><Activity className="size-5" />لا توجد تسجيلات بعد</div>}
          </CardContent>
        </Card>

        <div className="rounded-lg border bg-muted/40 px-4 py-3 text-sm" aria-live="polite">
          {!backendReady ? "خدمة الاستقبال غير مشغلة على المنفذ 8080" : message}
        </div>
      </div>
    </main>
  )
}
