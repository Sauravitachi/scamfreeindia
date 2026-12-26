/**
 * One call or meeting. Sound and video go directly between browsers (WebRTC);
 * the CRM server only passes on the details they need to find each other.
 */
(() => {
    const room = window.CALL_ROOM;
    const session = Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, "0")).join("");
    const isVideo = room.type === "video";
    const $ = (id) => document.getElementById(id);
    const peers = new Map(); // user id -> { pc, session, tile, video, queue, ready }

    let local, cameraTrack, screenTrack, timer, startedAt, ringing;
    let after = 0, outbox = [], joined = false, over = false, failures = 0;

    const setStatus = (text) => { $("status").textContent = text; };

    const endings = {
        ended: room.isMeeting ? "The meeting has ended." : "The call has ended.",
        declined: "Your call was declined.",
        missed: "No answer.",
        cancelled: "The call was cancelled.",
        replaced: "You opened this call in another tab.",
    };

    /* ---------- microphone and camera ---------- */

    function blankVideo() {
        const canvas = Object.assign(document.createElement("canvas"), { width: 640, height: 480 });
        canvas.getContext("2d").fillRect(0, 0, 640, 480);
        return canvas.captureStream(1).getVideoTracks()[0];
    }

    function silentAudio() {
        return new AudioContext().createMediaStreamDestination().stream.getAudioTracks()[0];
    }

    async function getTrack(constraints) {
        try {
            return (await navigator.mediaDevices.getUserMedia(constraints)).getTracks()[0];
        } catch (e) {
            return null;
        }
    }

    async function getMedia() {
        if (!navigator.mediaDevices) {
            throw new Error("Calls need a secure address. Open the CRM with https:// and try again.");
        }

        const audio = { echoCancellation: true, noiseSuppression: true };
        const video = { width: { ideal: 1280 }, height: { ideal: 720 } };
        let mic, cam;

        try {
            // Asking for both at once shows one permission question instead of two
            const stream = await navigator.mediaDevices.getUserMedia({ audio, video: isVideo && video });
            [mic] = stream.getAudioTracks();
            [cam] = stream.getVideoTracks();
        } catch (e) {
            mic = await getTrack({ audio });
            cam = isVideo ? await getTrack({ video }) : null;
        }

        const missing = [!mic && "microphone", isVideo && !cam && "camera"].filter(Boolean);
        if (missing.length) {
            $("warning").textContent = `Your ${missing.join(" and ")} could not be used. Allow access in the browser's address bar, then open the call again.`;
            $("warning").hidden = false;
        }

        // A silent or blank track keeps the connection the same shape, so others are still heard and seen
        $("mic").disabled = !mic;
        $("camera").disabled = !cam;
        local = new MediaStream([mic ?? silentAudio()]);
        if (isVideo) {
            cameraTrack = cam ?? blankVideo();
            local.addTrack(cameraTrack);
        }
    }

    /* ---------- tiles ---------- */

    function addTile(name, stream, own) {
        const tile = document.createElement("div");
        tile.className = "tile";
        const video = Object.assign(document.createElement(isVideo ? "video" : "audio"), { autoplay: true, playsInline: true, muted: own, srcObject: stream });
        const initial = Object.assign(document.createElement("div"), { className: "initial", textContent: name.trim().charAt(0).toUpperCase() });
        const label = Object.assign(document.createElement("div"), { className: "name", textContent: own ? "You" : name });
        initial.hidden = isVideo;
        tile.append(video, initial, label);
        $("tiles").append(tile);
        $("tiles").dataset.count = $("tiles").children.length;
        return { tile, video };
    }

    function play(video) {
        video.play().catch((e) => {
            // The browser blocked sound until the person clicks
            if (e.name === "NotAllowedError") $("sound").hidden = false;
        });
    }

    /* ---------- connections ---------- */

    function send(peer, type, data) {
        outbox.push({ to: peer.id, to_session: peer.session, type, data: JSON.stringify(data) });
    }

    function removePeer(id) {
        const peer = peers.get(id);
        if (!peer) return;
        peer.pc?.close();
        peer.tile.remove();
        peers.delete(id);
        $("tiles").dataset.count = $("tiles").children.length;
    }

    function openConnection(peer) {
        peer.pc?.close();
        const pc = new RTCPeerConnection({ iceServers: room.iceServers });
        const tracks = [];
        Object.assign(peer, { pc, ready: false, queue: [] });

        local.getAudioTracks().forEach((t) => pc.addTrack(t, local));
        if (isVideo) pc.addTrack(screenTrack ?? cameraTrack, local);

        pc.ontrack = (e) => {
            // A player that starts with an empty stream stays silent when sound is added later,
            // so it gets a new stream each time
            tracks.push(e.track);
            peer.video.srcObject = new MediaStream(tracks);
            play(peer.video);
        };
        pc.onicecandidate = (e) => { if (e.candidate) send(peer, "ice", e.candidate); };
        pc.onconnectionstatechange = () => {
            if (peer.pc !== pc) return;
            if (pc.connectionState === "connected") startedAt ??= Date.now();
            if (pc.connectionState === "failed") {
                peer.failed = (peer.failed ?? 0) + 1;
                if (peer.failed >= 2) $("network").hidden = false;
                if (room.userId < peer.id) offer(peer);
            }
        };
        return pc;
    }

    // Of any two people, the one with the lower id makes the offer, so they never both do
    async function offer(peer) {
        const pc = openConnection(peer);
        await pc.setLocalDescription(await pc.createOffer());
        send(peer, "offer", pc.localDescription);
    }

    async function receive(signal) {
        const peer = peers.get(signal.from);
        if (!peer || peer.session !== signal.from_session) return;
        const data = JSON.parse(signal.data);

        if (signal.type === "ice") {
            if (!peer.ready) return void peer.queue?.push(data);
            return peer.pc.addIceCandidate(data).catch(() => {});
        }

        const pc = signal.type === "offer" ? openConnection(peer) : peer.pc;
        await pc.setRemoteDescription(data);
        if (signal.type === "offer") {
            await pc.setLocalDescription(await pc.createAnswer());
            send(peer, "answer", pc.localDescription);
        }
        peer.ready = true;
        for (const candidate of peer.queue.splice(0)) await pc.addIceCandidate(candidate).catch(() => {});
    }

    /* ---------- talking to the server ---------- */

    async function post(url, body) {
        const res = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": room.token },
            body: JSON.stringify(body),
        });
        if (!res.ok) throw Object.assign(new Error("Request failed"), { status: res.status });
        return res.json();
    }

    async function sync() {
        const signals = outbox.splice(0, 200);
        try {
            const res = await post(room.syncUrl, { session, join: !joined, after, signals });
            joined = true;
            failures = 0;
            if (over) return;
            if (!res.peers) return finish(endings[res.status] ?? endings.ended);

            const online = new Map(res.peers.map((p) => [p.id, p]));
            for (const [id, peer] of [...peers]) {
                if (online.get(id)?.session !== peer.session) removePeer(id);
            }
            for (const p of res.peers) {
                if (peers.has(p.id)) continue;
                const peer = { id: p.id, session: p.session, queue: [], ...addTile(p.name, null, false) };
                peers.set(p.id, peer);
                if (room.userId < p.id) await offer(peer);
            }
            for (const signal of res.signals) {
                after = signal.id;
                try { await receive(signal); } catch (e) { console.error(e); }
            }
            showProgress(res.status);
        } catch (e) {
            if ([401, 403, 404, 419].includes(e.status)) return finish("You are no longer in this call. Sign in again if needed.");
            outbox.unshift(...signals);
            if (++failures >= 3) setStatus("Your internet connection is unstable. Reconnecting...");
        }
        const connecting = !peers.size || [...peers.values()].some((p) => p.pc?.connectionState !== "connected");
        if (!over) timer = setTimeout(sync, outbox.length ? 300 : connecting ? 1000 : 2500);
    }

    function showProgress(status) {
        ring(status === "ringing");
        const connected = [...peers.values()].some((p) => p.pc?.connectionState === "connected");
        if (connected) $("network").hidden = true;
        if (connected) return; // the clock below shows the time
        if (status === "ringing") setStatus("Ringing...");
        else if (peers.size) setStatus("Connecting...");
        else setStatus(room.isMeeting ? "Waiting for others to join" : "Connecting...");
    }

    function ring(on) {
        if (on && !ringing) {
            const tone = $("ringtone");
            tone.play().catch(() => {});
            ringing = setInterval(() => tone.play().catch(() => {}), 3000);
        } else if (!on && ringing) {
            clearInterval(ringing);
            ringing = null;
        }
    }

    setInterval(() => {
        const connected = [...peers.values()].some((p) => p.pc?.connectionState === "connected");
        if (over || !startedAt || !connected || failures >= 3) return;
        const s = Math.floor((Date.now() - startedAt) / 1000);
        setStatus(`${String(Math.floor(s / 60)).padStart(2, "0")}:${String(s % 60).padStart(2, "0")}`);
    }, 500);

    function finish(message) {
        over = true;
        clearTimeout(timer);
        ring(false);
        [...peers.keys()].forEach(removePeer);
        [...(local?.getTracks() ?? []), cameraTrack, screenTrack].forEach((t) => t?.stop());
        $("tiles").hidden = $("controls").hidden = $("network").hidden = $("sound").hidden = true;
        $("ending").hidden = false;
        $("ending-text").textContent = message;
        setStatus("");
    }

    function leave() {
        if (over || !joined) return;
        const data = new FormData();
        data.append("_token", room.token);
        data.append("session", session);
        navigator.sendBeacon(room.leaveUrl, data);
    }

    /* ---------- buttons ---------- */

    function toggle(button, track, on, off) {
        track.enabled = !track.enabled;
        button.classList.toggle("off", !track.enabled);
        button.title = track.enabled ? on : off;
        button.setAttribute("aria-label", button.title);
        button.querySelector("i").className = `ti ${button.dataset.icon}${track.enabled ? "" : "-off"}`;
    }

    function sendVideo(track) {
        for (const { pc } of peers.values()) {
            pc?.getSenders().find((s) => s.track?.kind === "video")?.replaceTrack(track);
        }
        own.srcObject = new MediaStream([track]);
    }

    let own;

    function stopSharing() {
        if (!screenTrack) return;
        screenTrack.stop();
        screenTrack = null;
        sendVideo(cameraTrack);
        $("share").classList.remove("on");
    }

    $("mic").onclick = () => toggle($("mic"), local.getAudioTracks()[0], "Mute", "Unmute");
    $("camera").onclick = () => toggle($("camera"), cameraTrack, "Turn camera off", "Turn camera on");
    $("share").onclick = async () => {
        if (screenTrack) return stopSharing();
        try {
            [screenTrack] = (await navigator.mediaDevices.getDisplayMedia({ video: true })).getVideoTracks();
        } catch (e) {
            return; // the person closed the screen picker
        }
        screenTrack.onended = stopSharing;
        sendVideo(screenTrack);
        $("share").classList.add("on");
    };
    $("hangup").onclick = () => { leave(); finish(room.isMeeting ? "You left the meeting." : endings.ended); };
    $("sound").onclick = () => { document.querySelectorAll("video, .tile audio").forEach((v) => v.play()); $("sound").hidden = true; };
    window.addEventListener("pagehide", leave);

    (async () => {
        $("camera").hidden = !isVideo;
        $("share").hidden = !isVideo || !navigator.mediaDevices?.getDisplayMedia;
        setStatus("Allow your microphone" + (isVideo ? " and camera" : "") + " to continue");
        try {
            await getMedia();
        } catch (e) {
            return finish(e.message);
        }
        own = addTile(room.userName, local, true).video;
        $("controls").hidden = false;
        sync();
    })();
})();
