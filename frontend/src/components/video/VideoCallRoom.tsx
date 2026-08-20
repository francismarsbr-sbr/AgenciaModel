import { useCallback, useEffect, useRef, useState } from 'react';
import { videoService } from '../../services/api';
import type { VideoSession } from '../../services/api';
import { getEcho } from '../../services/echo';
import { FloatingEmojiLayer, useFloatingEmojis } from './FloatingEmojis';
import { useAuth } from '../../context/AuthContext';
import { useToast } from '../../context/ToastContext';

const EMOJIS = ['❤️', '🔥', '😍', '👏', '🌹', '💎', '⭐', '😘', '🎉', '💯'];
const TIP_PRESETS = [5, 10, 25, 50];

const ICE_SERVERS: RTCIceServer[] = [
  { urls: 'stun:stun.l.google.com:19302' },
  { urls: 'stun:stun1.l.google.com:19302' },
];

type Props = {
  session: VideoSession;
  onSessionChange: (s: VideoSession) => void;
  onEnded: () => void;
};

export default function VideoCallRoom({ session, onSessionChange, onEnded }: Props) {
  const { user } = useAuth();
  const toast = useToast();
  const localRef = useRef<HTMLVideoElement>(null);
  const remoteRef = useRef<HTMLVideoElement>(null);
  const pcRef = useRef<RTCPeerConnection | null>(null);
  const localStreamRef = useRef<MediaStream | null>(null);
  const makingOffer = useRef(false);
  const { items: emojis, push: pushEmoji } = useFloatingEmojis();
  const [tipBusy, setTipBusy] = useState(false);
  const [connected, setConnected] = useState(false);
  const isClient = user?.rol.slug === 'cliente';
  const isPolite = (user?.id || 0) > Math.min(session.client_id, session.model_id);

  const sendSignal = useCallback(
    async (type: string, payload: Record<string, unknown>) => {
      await videoService.signal(session.id, type, payload);
    },
    [session.id]
  );

  const ensurePc = useCallback(async () => {
    if (pcRef.current) return pcRef.current;

    const pc = new RTCPeerConnection({ iceServers: ICE_SERVERS });
    pcRef.current = pc;

    pc.onicecandidate = (ev) => {
      if (ev.candidate) {
        sendSignal('ice-candidate', { candidate: ev.candidate.toJSON() });
      }
    };

    pc.ontrack = (ev) => {
      if (remoteRef.current) {
        remoteRef.current.srcObject = ev.streams[0];
        setConnected(true);
      }
    };

    pc.onnegotiationneeded = async () => {
      try {
        makingOffer.current = true;
        await pc.setLocalDescription(await pc.createOffer());
        await sendSignal('offer', { sdp: pc.localDescription });
      } catch {
        /* ignore glare races */
      } finally {
        makingOffer.current = false;
      }
    };

    const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
    localStreamRef.current = stream;
    if (localRef.current) localRef.current.srcObject = stream;
    stream.getTracks().forEach((t) => pc.addTrack(t, stream));

    return pc;
  }, [sendSignal]);

  useEffect(() => {
    let cancelled = false;

    (async () => {
      try {
        await ensurePc();
      } catch {
        if (!cancelled) toast.error('Cámara/micrófono', 'Permite acceso para la videollamada');
      }
    })();

    const echo = getEcho();
    const channel = echo.private(`video-session.${session.id}`);

    channel.listen('.webrtc.signal', async (data: {
      from_user_id: number;
      type: string;
      payload: { sdp?: RTCSessionDescriptionInit; candidate?: RTCIceCandidateInit };
    }) => {
      if (data.from_user_id === user?.id) return;
      const pc = await ensurePc();

      try {
        if (data.type === 'offer' && data.payload.sdp) {
          const offerCollision = makingOffer.current || pc.signalingState !== 'stable';
          if (offerCollision && !isPolite) return;
          await pc.setRemoteDescription(data.payload.sdp);
          await pc.setLocalDescription(await pc.createAnswer());
          await sendSignal('answer', { sdp: pc.localDescription });
        } else if (data.type === 'answer' && data.payload.sdp) {
          await pc.setRemoteDescription(data.payload.sdp);
        } else if (data.type === 'ice-candidate' && data.payload.candidate) {
          await pc.addIceCandidate(data.payload.candidate);
        } else if (data.type === 'hangup') {
          toast.info('Llamada', 'La otra persona colgó');
          onEnded();
        }
      } catch {
        /* ignore transient webrtc errors */
      }
    });

    channel.listen('.tip.sent', (data: { amount: string; from: { nombre: string } }) => {
      toast.success('Propina', `${data.from.nombre} envió $${data.amount}`);
      pushEmoji('💎');
    });

    channel.listen('.reaction.sent', (data: { emoji: string }) => {
      pushEmoji(data.emoji);
    });

    channel.listen('.session.updated', (data: { session: Partial<VideoSession> }) => {
      onSessionChange({ ...session, ...data.session } as VideoSession);
    });

    channel.listen('.session.force_ended', (data: { message: string }) => {
      toast.warning('Llamada terminada', data.message);
      onEnded();
    });

    const heartbeat = window.setInterval(() => {
      if (session.status === 'active') {
        videoService.heartbeat(session.id).then((r) => onSessionChange(r.data.session)).catch(() => {});
      }
    }, 20000);

    return () => {
      cancelled = true;
      window.clearInterval(heartbeat);
      echo.leave(`video-session.${session.id}`);
      localStreamRef.current?.getTracks().forEach((t) => t.stop());
      pcRef.current?.close();
      pcRef.current = null;
    };
  }, [session.id]);

  const sendTip = async (amount: number) => {
    setTipBusy(true);
    try {
      await videoService.tip(session.id, amount);
      pushEmoji('💰');
    } catch (err) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      toast.error('Propina', msg || 'No se pudo enviar');
    } finally {
      setTipBusy(false);
    }
  };

  const sendReact = async (emoji: string) => {
    pushEmoji(emoji);
    try {
      await videoService.react(session.id, emoji);
    } catch {
      /* local animation already shown */
    }
  };

  const hangup = async () => {
    try {
      await sendSignal('hangup', {});
      await videoService.end(session.id);
    } catch {
      /* ignore */
    }
    onEnded();
  };

  return (
    <div className="video-room">
      <div className="video-stage">
        <video ref={remoteRef} className="video-remote" autoPlay playsInline />
        <video ref={localRef} className="video-local" autoPlay playsInline muted />
        <FloatingEmojiLayer items={emojis} />
        {!connected && (
          <div className="video-waiting">
            Esperando al otro participante… (WebRTC P2P gratuito)
          </div>
        )}
      </div>

      <aside className="video-sidebar">
        <h3>Sesión #{session.id}</h3>
        <p className="video-meter">
          <strong>${session.rate_per_minute}</strong>/min
        </p>
        <p>Minutos cobrados: {session.billed_minutes}</p>
        <p>Facturado: ${session.billed_amount}</p>
        <p>Retenido: ${session.held_amount}</p>
        <p>Propinas: ${session.tips_amount}</p>

        {isClient && session.status === 'active' && (
          <div className="video-tips">
            <h4>Enviar propina</h4>
            <div className="video-tip-grid">
              {TIP_PRESETS.map((a) => (
                <button
                  key={a}
                  type="button"
                  className="btn-primary btn-sm"
                  disabled={tipBusy}
                  onClick={() => sendTip(a)}
                >
                  ${a}
                </button>
              ))}
            </div>
          </div>
        )}

        <div className="video-reactions">
          <h4>Reacciones</h4>
          <div className="video-emoji-grid">
            {EMOJIS.map((e) => (
              <button key={e} type="button" className="emoji-btn" onClick={() => sendReact(e)}>
                {e}
              </button>
            ))}
          </div>
        </div>

        <button type="button" className="btn-danger" style={{ marginTop: '1.5rem', width: '100%' }} onClick={hangup}>
          Colgar
        </button>
      </aside>
    </div>
  );
}
