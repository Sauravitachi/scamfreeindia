/**
 * Loaded on every admin page. Starts calls, rings when someone calls, and reminds about meetings.
 */
const CallCenter = {
    config: null,
    current: null,
    meeting: null,
    closedMeetings: new Set(),
    ringTimer: null,
    pageTitle: document.title,

    init(config) {
        this.config = config;

        // Browsers slow down timers in background tabs, but not inside a worker
        const code = `setInterval(() => postMessage(0), ${config.interval});`;
        try {
            const worker = new Worker(URL.createObjectURL(new Blob([code], { type: "text/javascript" })));
            worker.onmessage = () => this.check();
        } catch (e) {
            setInterval(() => this.check(), config.interval);
        }

        this.check();
    },

    async check() {
        if (this.checking) return;
        this.checking = true;
        try {
            const res = await $.ajax({ url: this.config.incomingUrl, method: "GET", timeout: 15000 });
            this.setIncoming(res.call);
            this.remind(res.meeting);
        } catch (e) {
            // offline or server busy: the next check tries again
        }
        this.checking = false;
    },

    // The window must open during the click itself, or the browser blocks it
    async start(userId, type) {
        const win = window.open("about:blank", "_blank");
        try {
            const res = await $.ajax({
                url: this.config.startUrl,
                method: "POST",
                data: { user_id: userId, type },
                headers: { "X-CSRF-TOKEN": getCsrfToken() },
            });
            win ? (win.location.href = res.room_url) : redirect(res.room_url);
        } catch (xhr) {
            win && win.close();
            toast.open({ type: "error", message: xhr.responseJSON?.message ?? "The call could not be started. Please try again." });
        }
    },

    setIncoming(call) {
        if (call?.id === this.current?.id) return;

        this.current = call;
        $("#incoming-call").remove();
        clearInterval(this.ringTimer);
        document.title = this.pageTitle;
        if (!call) return;

        const $box = $(`
            <div id="incoming-call" class="card shadow-lg" role="alertdialog" aria-label="Incoming call"
                style="position:fixed; right:24px; bottom:24px; width:320px; max-width:calc(100vw - 48px); z-index:10001;">
                <div class="card-body text-center">
                    <i class="ti ${call.type === "video" ? "ti-video" : "ti-phone"} text-primary" style="font-size:2.5rem;"></i>
                    <h3 class="mt-2 mb-1" data-name></h3>
                    <div class="text-secondary mb-3">Incoming ${call.type} call</div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-danger flex-fill" data-decline>Decline</button>
                        <button type="button" class="btn btn-success flex-fill" data-answer>Answer</button>
                    </div>
                </div>
            </div>`);
        $box.find("[data-name]").text(call.from);
        $box.find("[data-answer]").on("click", () => {
            window.open(call.room_url, "_blank") || redirect(call.room_url);
            this.hide();
        });
        $box.find("[data-decline]").on("click", () => {
            $.ajax({ url: call.decline_url, method: "POST", headers: { "X-CSRF-TOKEN": getCsrfToken() } });
            this.hide();
        });
        $("body").append($box);

        const ring = () => {
            // Browsers refuse sound until the page has been clicked once
            FFSound.notificationAudio && FFSound.notificationAudio.play().catch(() => {});
            document.title = document.title === this.pageTitle ? `${call.from} is calling` : this.pageTitle;
        };
        ring();
        this.ringTimer = setInterval(ring, 2000);
    },

    // Keeps this.current, so an answered or declined call does not pop up again
    hide() {
        $("#incoming-call").remove();
        clearInterval(this.ringTimer);
        document.title = this.pageTitle;
    },

    // Stays until the person joins, closes it, or the meeting is over
    remind(meeting) {
        if (meeting && this.closedMeetings.has(meeting.id)) meeting = null;
        const key = meeting && meeting.id + meeting.started;
        if (key === this.meeting) return;

        this.meeting = key;
        $("#meeting-reminder").remove();
        if (!meeting) return;

        const time = new Date(meeting.starts_at).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
        const $box = $(`
            <div id="meeting-reminder" class="card shadow-lg" role="alert"
                style="position:fixed; right:24px; top:24px; width:320px; max-width:calc(100vw - 48px); z-index:10000;">
                <div class="card-body">
                    <h3 class="mb-1" data-title></h3>
                    <div class="text-secondary mb-3">${meeting.started ? "The meeting has started" : `Meeting at ${time}`}</div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn flex-fill" data-close>Close</button>
                        <a class="btn btn-primary flex-fill" target="_blank" data-join>Join</a>
                    </div>
                </div>
            </div>`);
        $box.find("[data-title]").text(meeting.title);
        $box.find("[data-join]").attr("href", meeting.room_url);
        $box.find("[data-join]").on("click", () => $box.remove());
        $box.find("[data-close]").on("click", () => {
            this.closedMeetings.add(meeting.id);
            $.ajax({ url: meeting.close_url, method: "POST", headers: { "X-CSRF-TOKEN": getCsrfToken() } });
            $box.remove();
        });
        $("body").append($box);
        FFSound.notificationAudio && FFSound.notificationAudio.play().catch(() => {});
    },
};
