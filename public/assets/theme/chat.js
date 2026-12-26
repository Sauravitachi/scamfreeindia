/** Behaviour of the Chat Window page. The server side is App\Livewire\ChatWindow. */
document.addEventListener("alpine:init", () => {
    const REFRESH_MS = 5000;
    const drafts = {}; // unsent text for each person, kept while the page is open

    Alpine.data("chatWindow", () => ({
        unseen: false,
        atBottom: true,
        person: null,
        last: 0,
        incoming: 0,

        init() {
            const fit = () => this.fit();
            fit();
            addEventListener("resize", fit);
            // The on-screen keyboard changes this without a resize event
            window.visualViewport?.addEventListener("resize", fit);
            // Photos make the list taller after they load
            this.$el.addEventListener("load", () => this.atBottom && this.toBottom(), true);

            this.incoming = this.latestIncoming();
            this.update();
            Livewire.hook("morphed", ({ component }) => component.id === this.$wire.$id && this.update());

            let busy = false;
            const refresh = async () => {
                if (busy) return;
                busy = true;
                setTimeout(() => (busy = false), 20000); // a lost connection must not stop later checks
                await this.$wire.refreshChat(!document.hidden);
                busy = false;
            };
            setInterval(refresh, REFRESH_MS);
            document.addEventListener("visibilitychange", () => document.hidden || refresh());
        },

        fit() {
            const top = this.$el.getBoundingClientRect().top + scrollY;
            const height = window.visualViewport?.height ?? innerHeight;
            this.$el.style.setProperty("--chat-height", `${Math.max(320, height - top)}px`);
            if (this.atBottom) this.toBottom();
        },

        latestIncoming() {
            return Number(this.$root.querySelector("[data-incoming]").dataset.incoming);
        },

        // Runs after every change from the server
        update() {
            const incoming = this.latestIncoming();
            if (incoming > this.incoming) FFSound.notify();
            this.incoming = incoming;
            this.fit();

            const list = document.getElementById("chat-messages");
            const person = list?.dataset.person ?? null;
            const last = Number(list?.dataset.last ?? 0);

            if (person !== this.person || this.atBottom || (last > this.last && list.dataset.mine === "1")) this.toBottom();
            else if (last > this.last) this.unseen = true;
            this.person = person;
            this.last = last;
        },

        // Also called from inside the message box, where $root would be the message box
        toBottom() {
            const list = document.getElementById("chat-messages");
            if (list) list.scrollTop = list.scrollHeight;
            this.atBottom = true;
            this.unseen = false;
        },

        scrolled(e) {
            const list = e.target;
            this.atBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 60;
            if (this.atBottom) this.unseen = false;
        },

        async loadEarlier() {
            const list = document.getElementById("chat-messages");
            const fromBottom = list.scrollHeight - list.scrollTop;
            await this.$wire.loadEarlier();
            this.$nextTick(() => (list.scrollTop = list.scrollHeight - fromBottom));
        },
    }));

    Alpine.data("chatComposer", (person) => ({
        text: drafts[person] ?? "",
        stickers: false,
        uploading: false,
        sending: false,
        problem: "",

        init() {
            this.$watch("text", (text) => {
                drafts[person] = text;
                this.$nextTick(() => this.grow());
            });
            this.$nextTick(() => this.grow());
            if (matchMedia("(pointer: fine)").matches) this.$refs.text.focus();
        },

        grow() {
            const box = this.$refs.text;
            if (!box) return;
            box.style.height = "auto";
            box.style.height = `${Math.min(box.scrollHeight, 140)}px`;
        },

        // Enter sends on a computer and starts a new line on a phone
        enter(e) {
            if (e.shiftKey || e.isComposing || !matchMedia("(pointer: fine)").matches) return;
            e.preventDefault();
            this.send();
        },

        paste(e) {
            const file = [...e.clipboardData.files][0];
            if (!file) return;
            e.preventDefault();
            this.uploading = true;
            this.problem = "";
            this.$wire.upload("attachment", file, () => (this.uploading = false), () => {
                this.uploading = false;
                this.problem = "The file could not be uploaded. The limit is 10 MB.";
            });
        },

        async send() {
            const text = this.text;
            if (this.uploading || this.sending || (!text.trim() && !this.$root.querySelector(".chat-attachment img, .chat-attachment .ti-file"))) return;
            this.sending = true;
            this.problem = "";
            this.text = "";

            let settled = false;
            const giveBack = (problem) => {
                if (settled) return;
                settled = true;
                this.sending = false;
                this.text = this.text ? `${text}\n${this.text}` : text;
                this.problem = problem;
            };
            const timer = setTimeout(() => giveBack("The message may not have been sent. Check your connection."), 20000);
            const sent = await this.$wire.sendMessage(text);
            clearTimeout(timer);
            if (sent !== true) return giveBack("");
            settled = true;
            this.sending = false;
        },
    }));
});
