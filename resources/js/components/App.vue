<template>
    <div v-if="article != null" class="alert alert-primary" role="alert"
         style="position:fixed; top:20px; right:20px; max-width:340px; padding:12px 16px;
                background:#fff; border:1px solid #3498db; border-radius:8px;
                box-shadow:0 4px 12px rgba(0,0,0,0.2); z-index:9999;">
        {{ ["Добавлена новая статья", "Удалена статья"][article.del] }}
        <strong>
            <a :href="`/news/${article.id}`" style="color:#2c3e50;">{{ article.title }}</a>
        </strong>
        <button type="button" @click="article = null"
                style="display:block; margin-top:8px; background:none; border:none;
                       color:#7f8c8d; cursor:pointer; font-size:.8rem;">скрыть</button>
    </div>
</template>

<script>
export default {
    data() {
        return {
            article: null,
            // Через сколько миллисекунд уведомление скрывается само.
            hideAfter: 15000,
        };
    },
    created() {
        // Echo инициализируется только если задан VITE_PUSHER_APP_KEY (см. bootstrap.js).
        if (!window.Echo) {
            return;
        }

        window.Echo.channel('news').listen('ArticleCreated', (payload) => {
            console.log('ArticleCreated', payload);
            this.article = payload.article;
            this.scheduleHide();
        });
    },
    methods: {
        scheduleHide() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.article = null;
            }, this.hideAfter);
        },
    },
    beforeUnmount() {
        clearTimeout(this.timer);
    },
};
</script>
