-- Yii migration: m261227_000001_add_party_matching
-- Run either the Yii migration or this SQL for installations using the c2_ prefix.
ALTER TABLE c2_blind_box_party
    ADD COLUMN match_completed_at DATETIME NULL COMMENT '一键匹配完成时间，北京时间',
    ADD COLUMN match_result TEXT NULL COMMENT '首次一键匹配结果 JSON';

ALTER TABLE c2_signup_order
    ADD COLUMN table_assigned_at DATETIME NULL COMMENT '加入分组的时间，北京时间，历史未知时为空';

CREATE TABLE c2_blind_box_party_group (
    id BIGINT NOT NULL AUTO_INCREMENT COMMENT '分组 ID',
    party_id BIGINT NOT NULL COMMENT '组局活动 ID',
    event_date DATE NOT NULL COMMENT '场次日期，北京时间',
    starts_at DATETIME NULL COMMENT '场次开场时间，北京时间',
    table_no VARCHAR(40) NOT NULL COMMENT '场次内桌号，与报名订单关联',
    table_type VARCHAR(16) NULL COMMENT '桌型，历史混桌时为空',
    signup_date DATE NULL COMMENT '同桌报名日期，北京时间，历史跨日时为空',
    status TINYINT NOT NULL DEFAULT 1 COMMENT '记录状态',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (id),
    UNIQUE KEY ux_party_group_table (party_id, event_date, table_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
